<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Allow the two notifications about physician absences sent to the secretary.
     */
    public function up(): void
    {
        DB::statement('ALTER TABLE notifications DROP CONSTRAINT notifications_tipo_check');
        DB::statement("ALTER TABLE notifications ADD CONSTRAINT notifications_tipo_check CHECK (tipo IN ('turno_editado', 'turno_eliminado', 'bloqueo_creado', 'bloqueo_editado', 'ausencia_creada', 'ausencia_terminada'))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("DELETE FROM notifications WHERE tipo IN ('ausencia_creada', 'ausencia_terminada')");
        DB::statement('ALTER TABLE notifications DROP CONSTRAINT notifications_tipo_check');
        DB::statement("ALTER TABLE notifications ADD CONSTRAINT notifications_tipo_check CHECK (tipo IN ('turno_editado', 'turno_eliminado', 'bloqueo_creado', 'bloqueo_editado'))");
    }
};
