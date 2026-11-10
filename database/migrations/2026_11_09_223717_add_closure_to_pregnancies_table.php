<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Closure of a pregnancy: reason (App\Enums\PregnancyClosureReason), date and notes.
 * An ongoing pregnancy has no closure; a finished one registered as history may lack it.
 * Also lets the system author notifications (`creado_por` null) and adds the
 * `embarazo_sin_cierre` notification type.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pregnancies', function (Blueprint $table) {
            $table->string('motivo_cierre', 30)->nullable()->after('estado');
            $table->date('fecha_cierre')->nullable()->after('motivo_cierre');
            $table->text('observaciones_cierre')->nullable()->after('fecha_cierre');
        });

        DB::statement("ALTER TABLE pregnancies ADD CONSTRAINT pregnancies_motivo_cierre_check CHECK (motivo_cierre IN ('parto', 'cesarea', 'aborto_espontaneo', 'aborto_inducido', 'ectopico', 'mola', 'abandono', 'traslado', 'otro'))");
        DB::statement("ALTER TABLE pregnancies ADD CONSTRAINT pregnancies_cierre_check CHECK (estado = 'finalizado' OR (motivo_cierre IS NULL AND fecha_cierre IS NULL AND observaciones_cierre IS NULL))");
        DB::statement('ALTER TABLE pregnancies ADD CONSTRAINT pregnancies_fecha_cierre_check CHECK (fecha_cierre >= fum)');

        Schema::table('notifications', function (Blueprint $table) {
            $table->foreignId('creado_por')->nullable()->change();
        });

        DB::statement('ALTER TABLE notifications DROP CONSTRAINT notifications_tipo_check');
        DB::statement("ALTER TABLE notifications ADD CONSTRAINT notifications_tipo_check CHECK (tipo IN ('turno_editado', 'turno_eliminado', 'bloqueo_creado', 'bloqueo_editado', 'ausencia_creada', 'ausencia_terminada', 'embarazo_sin_cierre'))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("DELETE FROM notifications WHERE tipo = 'embarazo_sin_cierre' OR creado_por IS NULL");
        DB::statement('ALTER TABLE notifications DROP CONSTRAINT notifications_tipo_check');
        DB::statement("ALTER TABLE notifications ADD CONSTRAINT notifications_tipo_check CHECK (tipo IN ('turno_editado', 'turno_eliminado', 'bloqueo_creado', 'bloqueo_editado', 'ausencia_creada', 'ausencia_terminada'))");

        Schema::table('notifications', function (Blueprint $table) {
            $table->foreignId('creado_por')->nullable(false)->change();
        });

        DB::statement('ALTER TABLE pregnancies DROP CONSTRAINT pregnancies_fecha_cierre_check');
        DB::statement('ALTER TABLE pregnancies DROP CONSTRAINT pregnancies_cierre_check');
        DB::statement('ALTER TABLE pregnancies DROP CONSTRAINT pregnancies_motivo_cierre_check');

        Schema::table('pregnancies', function (Blueprint $table) {
            $table->dropColumn(['motivo_cierre', 'fecha_cierre', 'observaciones_cierre']);
        });
    }
};
