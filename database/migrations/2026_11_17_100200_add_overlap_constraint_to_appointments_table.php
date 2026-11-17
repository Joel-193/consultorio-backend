<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Two appointments that occupy the agenda (`programada` or `atendida`, the same states
 * `AgendaService` treats as busy) can never overlap on the same day, not even partially
 * (09:00–10:00 and 09:15–09:45). Laravel already checks it under an advisory lock; the
 * exclusion constraint is the last line of defence against any other writer.
 *
 * Ranges are half-open (`[)`), so 09:00–09:30 and 09:30–10:00 do not overlap. The partial
 * unique index on the start of a `programada` appointment stays: it is cheaper and older code
 * relies on its error. `btree_gist` (a trusted extension) lets the GiST index compare `fecha`.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE EXTENSION IF NOT EXISTS btree_gist;

            ALTER TABLE appointments
                ADD CONSTRAINT appointments_sin_solape
                EXCLUDE USING gist (
                    fecha WITH =,
                    tsrange(fecha + hora_inicio, fecha + hora_fin, '[)') WITH &&
                )
                WHERE (estado IN ('programada', 'atendida'));
        SQL);
    }

    /**
     * Reverse the migrations. The extension stays: other objects may use it.
     */
    public function down(): void
    {
        DB::unprepared('ALTER TABLE appointments DROP CONSTRAINT IF EXISTS appointments_sin_solape');
    }
};
