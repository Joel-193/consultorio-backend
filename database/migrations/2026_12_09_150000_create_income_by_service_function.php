<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * `fn_ingresos_por_servicio(desde, hasta)`: paid payments of a period per service, with the
 * number of payments and the total, the largest total first. It replaces the Eloquent
 * aggregation of the income report (B-13); the range includes the whole last day.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::unprepared('DROP FUNCTION IF EXISTS fn_ingresos_por_servicio(date, date)');

        DB::unprepared(<<<'SQL'
            CREATE FUNCTION fn_ingresos_por_servicio(p_desde date, p_hasta date)
            RETURNS TABLE (service_id bigint, servicio text, cantidad integer, total numeric)
            LANGUAGE plpgsql STABLE
            AS $$
            BEGIN
                IF p_hasta < p_desde THEN
                    RAISE EXCEPTION 'La fecha final (%) es anterior a la inicial (%).', p_hasta, p_desde USING ERRCODE = '22023';
                END IF;

                RETURN QUERY
                SELECT s.id, s.nombre::text, count(*)::integer, sum(p.monto)::numeric
                FROM payments p
                JOIN services s ON s.id = p.service_id
                WHERE p.estado = 'pagado'
                  AND p.fecha_pago >= p_desde::timestamp
                  AND p.fecha_pago < (p_hasta::timestamp + interval '1 day')
                GROUP BY s.id, s.nombre
                ORDER BY sum(p.monto) DESC, s.nombre;
            END;
            $$;
            SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared('DROP FUNCTION IF EXISTS fn_ingresos_por_servicio(date, date)');
    }
};
