<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Availability of the agenda (hours of attention lost to physician absences and clinic
 * closures) with PostgreSQL ranges:
 *
 * - `fn_horas(tsmultirange)`: hours covered by a set of time ranges.
 * - `fn_disponibilidad_por_dia(desde, hasta)`: per day, the hours of the shifts and how many
 *   of them a closure or an absence blocked. Ranges are merged (`range_agg`) and intersected
 *   (`*`), so overlapping blocks never count twice; a closure wins over an absence.
 * - `fn_horas_de_bloqueo(bloqueo, desde, hasta)`: shift hours one block covers in a period.
 * - `trg_bloqueo_citas_afectadas`: when a block is created or its dates or hours change, it
 *   keeps how many scheduled appointments it covered. Later they are rescheduled and that
 *   number would be lost.
 *
 * Shifts are the current ones (business hours keep no history).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->dropObjects();

        Schema::table('schedule_blocks', function ($table) {
            $table->unsignedInteger('citas_afectadas')->default(0)->after('motivo');
        });

        DB::unprepared(<<<'SQL'
            CREATE FUNCTION fn_horas(p_rangos tsmultirange)
            RETURNS numeric(8, 2)
            LANGUAGE sql IMMUTABLE
            AS $$
                SELECT COALESCE(sum(EXTRACT(EPOCH FROM upper(r) - lower(r))), 0)::numeric / 3600
                FROM unnest(p_rangos) AS r;
            $$;

            CREATE FUNCTION fn_disponibilidad_por_dia(p_desde date, p_hasta date)
            RETURNS TABLE (fecha date, horas_turno numeric(8, 2), horas_cierre numeric(8, 2), horas_ausencia numeric(8, 2))
            LANGUAGE sql STABLE
            AS $$
                WITH dias AS (
                    SELECT d::date AS dia FROM generate_series(p_desde::timestamp, p_hasta::timestamp, interval '1 day') AS d
                ),
                turnos AS (
                    SELECT dias.dia,
                        COALESCE(range_agg(tsrange(dias.dia + bh.hora_inicio, dias.dia + bh.hora_fin)) FILTER (WHERE bh.id IS NOT NULL), '{}'::tsmultirange) AS rango
                    FROM dias
                    LEFT JOIN business_hours bh ON bh.dia_semana = EXTRACT(ISODOW FROM dias.dia)
                    GROUP BY dias.dia
                ),
                bloqueos AS (
                    SELECT dias.dia,
                        COALESCE(range_agg(
                            CASE WHEN sb.hora_inicio IS NULL THEN tsrange(dias.dia::timestamp, (dias.dia + 1)::timestamp)
                                 ELSE tsrange(dias.dia + sb.hora_inicio, dias.dia + sb.hora_fin) END
                        ) FILTER (WHERE sb.tipo = 'cierre_consultorio'), '{}'::tsmultirange) AS cierre,
                        COALESCE(range_agg(
                            CASE WHEN sb.hora_inicio IS NULL THEN tsrange(dias.dia::timestamp, (dias.dia + 1)::timestamp)
                                 ELSE tsrange(dias.dia + sb.hora_inicio, dias.dia + sb.hora_fin) END
                        ) FILTER (WHERE sb.tipo = 'ausencia_medico'), '{}'::tsmultirange) AS ausencia
                    FROM dias
                    LEFT JOIN schedule_blocks sb ON dias.dia BETWEEN sb.fecha_inicio AND sb.fecha_fin
                    GROUP BY dias.dia
                )
                SELECT t.dia,
                    fn_horas(t.rango)::numeric(8, 2),
                    fn_horas(t.rango * b.cierre)::numeric(8, 2),
                    fn_horas((t.rango - b.cierre) * b.ausencia)::numeric(8, 2)
                FROM turnos t
                JOIN bloqueos b USING (dia)
                ORDER BY t.dia;
            $$;

            CREATE FUNCTION fn_horas_de_bloqueo(p_bloqueo bigint, p_desde date, p_hasta date)
            RETURNS numeric(8, 2)
            LANGUAGE sql STABLE
            AS $$
                SELECT COALESCE(sum(fn_horas(t.rango * b.rango)), 0)::numeric(8, 2)
                FROM schedule_blocks sb
                CROSS JOIN LATERAL generate_series(
                    GREATEST(sb.fecha_inicio, p_desde)::timestamp, LEAST(sb.fecha_fin, p_hasta)::timestamp, interval '1 day'
                ) AS d
                CROSS JOIN LATERAL (
                    SELECT COALESCE(range_agg(tsrange(d::date + bh.hora_inicio, d::date + bh.hora_fin)), '{}'::tsmultirange) AS rango
                    FROM business_hours bh
                    WHERE bh.dia_semana = EXTRACT(ISODOW FROM d)
                ) AS t
                CROSS JOIN LATERAL (
                    SELECT CASE WHEN sb.hora_inicio IS NULL THEN tsmultirange(tsrange(d, d + interval '1 day'))
                                ELSE tsmultirange(tsrange(d::date + sb.hora_inicio, d::date + sb.hora_fin)) END AS rango
                ) AS b
                WHERE sb.id = p_bloqueo;
            $$;

            CREATE FUNCTION fn_bloqueo_citas_afectadas()
            RETURNS trigger
            LANGUAGE plpgsql
            AS $$
            BEGIN
                NEW.citas_afectadas := (
                    SELECT count(*)
                    FROM appointments a
                    WHERE a.estado = 'programada'
                        AND a.fecha BETWEEN NEW.fecha_inicio AND NEW.fecha_fin
                        AND (NEW.hora_inicio IS NULL OR (a.hora_inicio < NEW.hora_fin AND NEW.hora_inicio < a.hora_fin))
                );

                RETURN NEW;
            END;
            $$;

            CREATE TRIGGER trg_bloqueo_citas_afectadas
                BEFORE INSERT OR UPDATE OF fecha_inicio, fecha_fin, hora_inicio, hora_fin ON schedule_blocks
                FOR EACH ROW EXECUTE FUNCTION fn_bloqueo_citas_afectadas();

            UPDATE schedule_blocks SET fecha_inicio = fecha_inicio;
        SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->dropObjects();

        if (Schema::hasColumn('schedule_blocks', 'citas_afectadas')) {
            Schema::table('schedule_blocks', fn ($table) => $table->dropColumn('citas_afectadas'));
        }
    }

    /**
     * `migrate:fresh` drops the tables (and the trigger with them) but not the functions.
     */
    private function dropObjects(): void
    {
        DB::unprepared(<<<'SQL'
            DROP TRIGGER IF EXISTS trg_bloqueo_citas_afectadas ON schedule_blocks;
            DROP FUNCTION IF EXISTS fn_bloqueo_citas_afectadas();
            DROP FUNCTION IF EXISTS fn_horas_de_bloqueo(bigint, date, date);
            DROP FUNCTION IF EXISTS fn_disponibilidad_por_dia(date, date);
            DROP FUNCTION IF EXISTS fn_horas(tsmultirange);
        SQL);
    }
};
