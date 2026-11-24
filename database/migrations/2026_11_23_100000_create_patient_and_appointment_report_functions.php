<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Database objects for the patients report (RF22) and the appointments report (RF23).
 * Like the income report, the database aggregates and Laravel applies the rules:
 *
 * - `fn_pacientes_por_periodo(desde, hasta, agrupacion)`: patients registered per day or per
 *   month and the running total, one row per period even when nobody registered.
 * - `fn_pacientes_distribucion(fecha)`: active patients on a date per marital status and per age range.
 * - `fn_citas_por_periodo(desde, hasta, agrupacion)`: appointments per day or per month and per state.
 * - `fn_citas_por_tipo(desde, hasta)`: appointments of a period per consultation type and per state.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->dropObjects();

        DB::unprepared(<<<'SQL'
            CREATE FUNCTION fn_pacientes_por_periodo(p_desde date, p_hasta date, p_agrupacion text DEFAULT 'dia')
            RETURNS TABLE (periodo date, nuevos integer, acumulados integer)
            LANGUAGE plpgsql STABLE
            AS $$
            DECLARE
                v_unidad text;
                v_paso interval;
            BEGIN
                IF p_agrupacion NOT IN ('dia', 'mes') THEN
                    RAISE EXCEPTION 'Agrupación no válida: %. Use dia o mes.', p_agrupacion USING ERRCODE = '22023';
                END IF;

                IF p_hasta < p_desde THEN
                    RAISE EXCEPTION 'La fecha final (%) es anterior a la inicial (%).', p_hasta, p_desde USING ERRCODE = '22023';
                END IF;

                v_unidad := CASE p_agrupacion WHEN 'dia' THEN 'day' ELSE 'month' END;
                v_paso := ('1 ' || v_unidad)::interval;

                RETURN QUERY
                SELECT
                    s.inicio::date,
                    (SELECT count(*) FROM patients p
                        WHERE p.deleted_at IS NULL
                        AND p.created_at >= greatest(s.inicio, p_desde::timestamp)
                        AND p.created_at < least(s.inicio + v_paso, p_hasta::timestamp + interval '1 day'))::integer,
                    (SELECT count(*) FROM patients p
                        WHERE p.deleted_at IS NULL
                        AND p.created_at < least(s.inicio + v_paso, p_hasta::timestamp + interval '1 day'))::integer
                FROM generate_series(date_trunc(v_unidad, p_desde::timestamp), date_trunc(v_unidad, p_hasta::timestamp), v_paso) AS s(inicio)
                ORDER BY s.inicio;
            END;
            $$;

            CREATE FUNCTION fn_pacientes_distribucion(p_fecha date)
            RETURNS TABLE (dimension text, categoria text, cantidad integer)
            LANGUAGE sql STABLE
            AS $$
                WITH base AS (
                    SELECT
                        COALESCE(estado_civil, 'sin_dato') AS civil,
                        date_part('year', age(p_fecha, fecha_nacimiento))::integer AS edad
                    FROM patients
                    WHERE deleted_at IS NULL
                    AND created_at < p_fecha::timestamp + interval '1 day'
                )
                SELECT d.dimension, d.categoria, d.cantidad FROM (
                    SELECT 1 AS grupo, c.orden, 'estado_civil'::text AS dimension, c.categoria::text AS categoria, count(b.civil)::integer AS cantidad
                    FROM unnest(ARRAY['soltera', 'casada', 'union_libre', 'divorciada', 'viuda', 'sin_dato']) WITH ORDINALITY AS c(categoria, orden)
                    LEFT JOIN base b ON b.civil = c.categoria
                    GROUP BY c.categoria, c.orden
                    UNION ALL
                    SELECT 2, r.orden, 'edad', r.categoria, count(b.edad)::integer
                    FROM (VALUES ('0-17', 0, 17, 1), ('18-24', 18, 24, 2), ('25-34', 25, 34, 3), ('35-44', 35, 44, 4), ('45-54', 45, 54, 5), ('55+', 55, 200, 6))
                        AS r(categoria, minimo, maximo, orden)
                    LEFT JOIN base b ON b.edad BETWEEN r.minimo AND r.maximo
                    GROUP BY r.categoria, r.orden
                ) AS d
                ORDER BY d.grupo, d.orden;
            $$;

            CREATE FUNCTION fn_citas_por_periodo(p_desde date, p_hasta date, p_agrupacion text DEFAULT 'dia')
            RETURNS TABLE (periodo date, programadas integer, atendidas integer, no_asistio integer, canceladas integer, total integer)
            LANGUAGE plpgsql STABLE
            AS $$
            DECLARE
                v_unidad text;
                v_paso interval;
            BEGIN
                IF p_agrupacion NOT IN ('dia', 'mes') THEN
                    RAISE EXCEPTION 'Agrupación no válida: %. Use dia o mes.', p_agrupacion USING ERRCODE = '22023';
                END IF;

                IF p_hasta < p_desde THEN
                    RAISE EXCEPTION 'La fecha final (%) es anterior a la inicial (%).', p_hasta, p_desde USING ERRCODE = '22023';
                END IF;

                v_unidad := CASE p_agrupacion WHEN 'dia' THEN 'day' ELSE 'month' END;
                v_paso := ('1 ' || v_unidad)::interval;

                RETURN QUERY
                SELECT
                    s.inicio::date,
                    (count(a.id) FILTER (WHERE a.estado = 'programada'))::integer,
                    (count(a.id) FILTER (WHERE a.estado = 'atendida'))::integer,
                    (count(a.id) FILTER (WHERE a.estado = 'no_asistio'))::integer,
                    (count(a.id) FILTER (WHERE a.estado = 'cancelada'))::integer,
                    count(a.id)::integer
                FROM generate_series(date_trunc(v_unidad, p_desde::timestamp), date_trunc(v_unidad, p_hasta::timestamp), v_paso) AS s(inicio)
                LEFT JOIN appointments a
                    ON a.fecha >= s.inicio::date
                    AND a.fecha < (s.inicio + v_paso)::date
                    AND a.fecha BETWEEN p_desde AND p_hasta
                GROUP BY s.inicio
                ORDER BY s.inicio;
            END;
            $$;

            CREATE FUNCTION fn_citas_por_tipo(p_desde date, p_hasta date)
            RETURNS TABLE (tipo_id bigint, tipo varchar, programadas integer, atendidas integer, no_asistio integer, canceladas integer, total integer)
            LANGUAGE sql STABLE
            AS $$
                SELECT
                    t.id,
                    COALESCE(t.nombre, 'Sin tipo de consulta')::varchar,
                    (count(a.id) FILTER (WHERE a.estado = 'programada'))::integer,
                    (count(a.id) FILTER (WHERE a.estado = 'atendida'))::integer,
                    (count(a.id) FILTER (WHERE a.estado = 'no_asistio'))::integer,
                    (count(a.id) FILTER (WHERE a.estado = 'cancelada'))::integer,
                    count(a.id)::integer
                FROM appointments a
                LEFT JOIN consultation_types t ON t.id = a.consultation_type_id
                WHERE a.fecha BETWEEN p_desde AND p_hasta
                GROUP BY t.id, t.nombre
                ORDER BY count(a.id) DESC, t.nombre NULLS LAST;
            $$;
        SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->dropObjects();
    }

    /**
     * Drop the objects first: `migrate:fresh` drops the tables but not the functions.
     */
    private function dropObjects(): void
    {
        DB::unprepared(<<<'SQL'
            DROP FUNCTION IF EXISTS fn_citas_por_tipo(date, date);
            DROP FUNCTION IF EXISTS fn_citas_por_periodo(date, date, text);
            DROP FUNCTION IF EXISTS fn_pacientes_distribucion(date);
            DROP FUNCTION IF EXISTS fn_pacientes_por_periodo(date, date, text);
        SQL);
    }
};
