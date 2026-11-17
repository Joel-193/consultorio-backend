<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Integrity of clinical records and payments at the database level:
 *
 * - `trg_clinico_sin_borrado` on `medical_histories`, `consultations`, `pregnancies` and
 *   `prenatal_controls`: a clinical record is never hard deleted (the API only soft deletes
 *   patients and never deletes these rows). A maintenance task that really must delete one
 *   runs `SET LOCAL app.permitir_borrado = '1'` inside its own transaction first.
 * - `fn_pagos_inmutables` now also keeps the payment method, transfer reference and bank,
 *   so a cash payment can never become a transfer (or the other way around) afterwards.
 */
return new class extends Migration
{
    /**
     * Tables whose rows hold clinical data.
     */
    private const CLINICAL_TABLES = ['medical_histories', 'consultations', 'pregnancies', 'prenatal_controls'];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->dropClinicalObjects();

        DB::unprepared(<<<'SQL'
            CREATE FUNCTION fn_clinico_sin_borrado()
            RETURNS trigger
            LANGUAGE plpgsql
            AS $$
            BEGIN
                IF current_setting('app.permitir_borrado', true) = '1' THEN
                    RETURN OLD;
                END IF;

                RAISE EXCEPTION 'Los registros clínicos no se eliminan (tabla %).', TG_TABLE_NAME USING ERRCODE = 'P0001';
            END;
            $$;
        SQL);

        foreach (self::CLINICAL_TABLES as $table) {
            DB::unprepared("CREATE TRIGGER trg_clinico_sin_borrado BEFORE DELETE ON {$table} FOR EACH ROW EXECUTE FUNCTION fn_clinico_sin_borrado()");
        }

        $this->replacePaymentsFunction(<<<'SQL'
            IF NEW.numero_recibo IS DISTINCT FROM OLD.numero_recibo
                OR NEW.monto IS DISTINCT FROM OLD.monto
                OR NEW.patient_id IS DISTINCT FROM OLD.patient_id
                OR NEW.service_id IS DISTINCT FROM OLD.service_id
                OR NEW.fecha_pago IS DISTINCT FROM OLD.fecha_pago
                OR NEW.registrado_por IS DISTINCT FROM OLD.registrado_por
                OR NEW.metodo_pago IS DISTINCT FROM OLD.metodo_pago
                OR NEW.referencia IS DISTINCT FROM OLD.referencia
                OR NEW.banco IS DISTINCT FROM OLD.banco THEN
                RAISE EXCEPTION 'Un pago registrado no cambia su recibo, monto, paciente, servicio, fecha, autor ni método de pago: anúlelo y regístrelo de nuevo.' USING ERRCODE = 'P0001';
            END IF;
        SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->dropClinicalObjects();

        $this->replacePaymentsFunction(<<<'SQL'
            IF NEW.numero_recibo IS DISTINCT FROM OLD.numero_recibo
                OR NEW.monto IS DISTINCT FROM OLD.monto
                OR NEW.patient_id IS DISTINCT FROM OLD.patient_id
                OR NEW.service_id IS DISTINCT FROM OLD.service_id
                OR NEW.fecha_pago IS DISTINCT FROM OLD.fecha_pago
                OR NEW.registrado_por IS DISTINCT FROM OLD.registrado_por THEN
                RAISE EXCEPTION 'Un pago registrado no cambia su recibo, monto, paciente, servicio, fecha ni autor: anúlelo y regístrelo de nuevo.' USING ERRCODE = 'P0001';
            END IF;
        SQL);
    }

    /**
     * `fn_pagos_inmutables` with the given check of the receipt data (the trigger that
     * calls it, from `create_report_functions_and_payments_trigger`, stays as is).
     */
    private function replacePaymentsFunction(string $receiptCheck): void
    {
        DB::unprepared(<<<SQL
            CREATE OR REPLACE FUNCTION fn_pagos_inmutables()
            RETURNS trigger
            LANGUAGE plpgsql
            AS \$\$
            BEGIN
                IF TG_OP = 'DELETE' THEN
                    RAISE EXCEPTION 'Los pagos no se eliminan: anule el pago con su motivo.' USING ERRCODE = 'P0001';
                END IF;

                {$receiptCheck}

                IF OLD.estado = 'anulado' AND NEW.estado <> 'anulado' THEN
                    RAISE EXCEPTION 'Un pago anulado no se puede reactivar.' USING ERRCODE = 'P0001';
                END IF;

                RETURN NEW;
            END;
            \$\$;
        SQL);
    }

    /**
     * `migrate:fresh` drops the tables (and their triggers) but not the function.
     */
    private function dropClinicalObjects(): void
    {
        foreach (self::CLINICAL_TABLES as $table) {
            DB::unprepared("DROP TRIGGER IF EXISTS trg_clinico_sin_borrado ON {$table}");
        }

        DB::unprepared('DROP FUNCTION IF EXISTS fn_clinico_sin_borrado()');
    }
};
