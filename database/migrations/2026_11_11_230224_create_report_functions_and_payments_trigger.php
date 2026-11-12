<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Database objects for reports, the dashboard and the integrity of payments. Business
 * rules stay in Laravel; the database aggregates and protects the data:
 *
 * - `fn_ingresos_por_periodo(desde, hasta, agrupacion)`: income per day or per month,
 *   one row per period even without payments (income report, dashboard, cash closing).
 * - `fn_citas_por_estado(desde, hasta)`: appointments of a period per state (dashboard).
 * - `fn_resumen_dashboard(fecha)`: counters of the day and its month (dashboard).
 * - `trg_pagos_inmutables`: a payment is never deleted, its receipt number, amount,
 *   patient, service, date and author never change, and a voided payment stays voided.
 * - `sp_cerrar_caja(fecha, usuario, cerrado_en)`: saves the snapshot of a day's cash closing.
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
            CREATE FUNCTION fn_ingresos_por_periodo(p_desde date, p_hasta date, p_agrupacion text DEFAULT 'dia')
            RETURNS TABLE (
                periodo date,
                efectivo_cantidad integer,
                efectivo_total numeric(12, 2),
                transferencias_cantidad integer,
                transferencias_total numeric(12, 2),
                pendientes_cantidad integer,
                pendientes_total numeric(12, 2),
                anulados_cantidad integer,
                total_cobrado numeric(12, 2)
            )
            LANGUAGE plpgsql STABLE
            AS $$
            DECLARE
                v_paso interval;
                v_unidad text;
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
                    (count(p.id) FILTER (WHERE p.estado = 'pagado' AND p.metodo_pago = 'efectivo'))::integer,
                    COALESCE(sum(p.monto) FILTER (WHERE p.estado = 'pagado' AND p.metodo_pago = 'efectivo'), 0)::numeric(12, 2),
                    (count(p.id) FILTER (WHERE p.estado = 'pagado' AND p.metodo_pago = 'transferencia'))::integer,
                    COALESCE(sum(p.monto) FILTER (WHERE p.estado = 'pagado' AND p.metodo_pago = 'transferencia'), 0)::numeric(12, 2),
                    (count(p.id) FILTER (WHERE p.estado = 'pendiente'))::integer,
                    COALESCE(sum(p.monto) FILTER (WHERE p.estado = 'pendiente'), 0)::numeric(12, 2),
                    (count(p.id) FILTER (WHERE p.estado = 'anulado'))::integer,
                    COALESCE(sum(p.monto) FILTER (WHERE p.estado = 'pagado'), 0)::numeric(12, 2)
                FROM generate_series(date_trunc(v_unidad, p_desde::timestamp), date_trunc(v_unidad, p_hasta::timestamp), v_paso) AS s(inicio)
                LEFT JOIN payments p
                    ON p.fecha_pago >= s.inicio
                    AND p.fecha_pago < s.inicio + v_paso
                    AND p.fecha_pago >= p_desde::timestamp
                    AND p.fecha_pago < p_hasta::timestamp + interval '1 day'
                GROUP BY s.inicio
                ORDER BY s.inicio;
            END;
            $$;

            CREATE FUNCTION fn_citas_por_estado(p_desde date, p_hasta date)
            RETURNS TABLE (estado varchar, cantidad integer)
            LANGUAGE sql STABLE
            AS $$
                SELECT e.estado::varchar, count(a.id)::integer
                FROM unnest(ARRAY['programada', 'atendida', 'no_asistio', 'cancelada']) WITH ORDINALITY AS e(estado, orden)
                LEFT JOIN appointments a ON a.estado = e.estado AND a.fecha BETWEEN p_desde AND p_hasta
                GROUP BY e.estado, e.orden
                ORDER BY e.orden;
            $$;

            CREATE FUNCTION fn_resumen_dashboard(p_fecha date)
            RETURNS TABLE (
                citas_hoy integer,
                citas_atendidas_hoy integer,
                citas_programadas_hoy integer,
                pacientes_activos integer,
                pacientes_nuevos_mes integer,
                ingresos_hoy numeric(12, 2),
                ingresos_mes numeric(12, 2),
                transferencias_pendientes integer,
                monto_pendiente numeric(12, 2)
            )
            LANGUAGE sql STABLE
            AS $$
                SELECT
                    (SELECT count(*) FROM appointments WHERE fecha = p_fecha AND estado <> 'cancelada')::integer,
                    (SELECT count(*) FROM appointments WHERE fecha = p_fecha AND estado = 'atendida')::integer,
                    (SELECT count(*) FROM appointments WHERE fecha = p_fecha AND estado = 'programada')::integer,
                    (SELECT count(*) FROM patients WHERE deleted_at IS NULL)::integer,
                    (SELECT count(*) FROM patients
                        WHERE deleted_at IS NULL
                        AND created_at >= date_trunc('month', p_fecha::timestamp)
                        AND created_at < p_fecha::timestamp + interval '1 day')::integer,
                    (SELECT i.total_cobrado FROM fn_ingresos_por_periodo(p_fecha, p_fecha, 'dia') AS i),
                    (SELECT sum(i.total_cobrado) FROM fn_ingresos_por_periodo(date_trunc('month', p_fecha::timestamp)::date, p_fecha, 'dia') AS i)::numeric(12, 2),
                    (SELECT count(*) FROM payments WHERE estado = 'pendiente')::integer,
                    (SELECT COALESCE(sum(monto), 0) FROM payments WHERE estado = 'pendiente')::numeric(12, 2);
            $$;

            CREATE FUNCTION fn_pagos_inmutables()
            RETURNS trigger
            LANGUAGE plpgsql
            AS $$
            BEGIN
                IF TG_OP = 'DELETE' THEN
                    RAISE EXCEPTION 'Los pagos no se eliminan: anule el pago con su motivo.' USING ERRCODE = 'P0001';
                END IF;

                IF NEW.numero_recibo IS DISTINCT FROM OLD.numero_recibo
                    OR NEW.monto IS DISTINCT FROM OLD.monto
                    OR NEW.patient_id IS DISTINCT FROM OLD.patient_id
                    OR NEW.service_id IS DISTINCT FROM OLD.service_id
                    OR NEW.fecha_pago IS DISTINCT FROM OLD.fecha_pago
                    OR NEW.registrado_por IS DISTINCT FROM OLD.registrado_por THEN
                    RAISE EXCEPTION 'Un pago registrado no cambia su recibo, monto, paciente, servicio, fecha ni autor: anúlelo y regístrelo de nuevo.' USING ERRCODE = 'P0001';
                END IF;

                IF OLD.estado = 'anulado' AND NEW.estado <> 'anulado' THEN
                    RAISE EXCEPTION 'Un pago anulado no se puede reactivar.' USING ERRCODE = 'P0001';
                END IF;

                RETURN NEW;
            END;
            $$;

            CREATE TRIGGER trg_pagos_inmutables
                BEFORE UPDATE OR DELETE ON payments
                FOR EACH ROW EXECUTE FUNCTION fn_pagos_inmutables();

            CREATE PROCEDURE sp_cerrar_caja(p_fecha date, p_usuario bigint, p_cerrado_en timestamp DEFAULT LOCALTIMESTAMP(0))
            LANGUAGE plpgsql
            AS $$
            DECLARE
                r record;
            BEGIN
                SELECT * INTO r FROM fn_ingresos_por_periodo(p_fecha, p_fecha, 'dia');

                INSERT INTO cash_closings (
                    fecha, cerrado_por, cerrado_en,
                    efectivo_cantidad, efectivo_total, transferencias_cantidad, transferencias_total,
                    pendientes_cantidad, pendientes_total, anulados_cantidad, total_cobrado,
                    created_at, updated_at
                ) VALUES (
                    p_fecha, p_usuario, p_cerrado_en,
                    r.efectivo_cantidad, r.efectivo_total, r.transferencias_cantidad, r.transferencias_total,
                    r.pendientes_cantidad, r.pendientes_total, r.anulados_cantidad, r.total_cobrado,
                    p_cerrado_en, p_cerrado_en
                )
                ON CONFLICT (fecha) DO UPDATE SET
                    cerrado_por = EXCLUDED.cerrado_por,
                    cerrado_en = EXCLUDED.cerrado_en,
                    efectivo_cantidad = EXCLUDED.efectivo_cantidad,
                    efectivo_total = EXCLUDED.efectivo_total,
                    transferencias_cantidad = EXCLUDED.transferencias_cantidad,
                    transferencias_total = EXCLUDED.transferencias_total,
                    pendientes_cantidad = EXCLUDED.pendientes_cantidad,
                    pendientes_total = EXCLUDED.pendientes_total,
                    anulados_cantidad = EXCLUDED.anulados_cantidad,
                    total_cobrado = EXCLUDED.total_cobrado,
                    updated_at = EXCLUDED.updated_at;
            END;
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
     * Drop the objects first: `migrate:fresh` drops the tables (and the trigger with
     * them) but not the functions nor the procedure.
     */
    private function dropObjects(): void
    {
        DB::unprepared(<<<'SQL'
            DROP TRIGGER IF EXISTS trg_pagos_inmutables ON payments;
            DROP PROCEDURE IF EXISTS sp_cerrar_caja(date, bigint, timestamp);
            DROP FUNCTION IF EXISTS fn_pagos_inmutables();
            DROP FUNCTION IF EXISTS fn_resumen_dashboard(date);
            DROP FUNCTION IF EXISTS fn_citas_por_estado(date, date);
            DROP FUNCTION IF EXISTS fn_ingresos_por_periodo(date, date, text);
        SQL);
    }
};
