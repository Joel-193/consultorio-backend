<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The audit log is append-only (LOPDP): `trg_auditoria_inmutable` rejects any UPDATE or
 * DELETE of a row and `trg_auditoria_sin_vaciar` rejects a TRUNCATE, even from a direct
 * connection to the database. `migrate:fresh` still works because it drops the table.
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
            CREATE FUNCTION fn_auditoria_inmutable()
            RETURNS trigger
            LANGUAGE plpgsql
            AS $$
            BEGIN
                RAISE EXCEPTION 'La bitácora de auditoría no se modifica ni se elimina.' USING ERRCODE = 'P0001';
            END;
            $$;

            CREATE TRIGGER trg_auditoria_inmutable
                BEFORE UPDATE OR DELETE ON audit_logs
                FOR EACH ROW EXECUTE FUNCTION fn_auditoria_inmutable();

            CREATE TRIGGER trg_auditoria_sin_vaciar
                BEFORE TRUNCATE ON audit_logs
                FOR EACH STATEMENT EXECUTE FUNCTION fn_auditoria_inmutable();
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
     * `migrate:fresh` drops the table (and its triggers) but not the function.
     */
    private function dropObjects(): void
    {
        DB::unprepared(<<<'SQL'
            DROP TRIGGER IF EXISTS trg_auditoria_inmutable ON audit_logs;
            DROP TRIGGER IF EXISTS trg_auditoria_sin_vaciar ON audit_logs;
            DROP FUNCTION IF EXISTS fn_auditoria_inmutable();
        SQL);
    }
};
