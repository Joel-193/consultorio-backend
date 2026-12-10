<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds the `cita_creada` notification type: the physician is told about appointments the
 * secretary books or moves (B-20).
 */
return new class extends Migration
{
    private const TIPOS_ANTERIORES = "'turno_editado', 'turno_eliminado', 'bloqueo_creado', 'bloqueo_editado', 'ausencia_creada', 'ausencia_terminada', 'embarazo_sin_cierre'";

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement('ALTER TABLE notifications DROP CONSTRAINT notifications_tipo_check');
        DB::statement('ALTER TABLE notifications ADD CONSTRAINT notifications_tipo_check CHECK (tipo IN ('.self::TIPOS_ANTERIORES.", 'cita_creada'))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("DELETE FROM notifications WHERE tipo = 'cita_creada'");
        DB::statement('ALTER TABLE notifications DROP CONSTRAINT notifications_tipo_check');
        DB::statement('ALTER TABLE notifications ADD CONSTRAINT notifications_tipo_check CHECK (tipo IN ('.self::TIPOS_ANTERIORES.'))');
    }
};
