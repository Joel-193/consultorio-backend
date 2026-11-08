<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Split blocked time into clinic closures (administrator, whole days) and physician
     * absences (by days or hours). Every existing block becomes a clinic closure. Who created
     * each block is already stored in registrado_por.
     */
    public function up(): void
    {
        Schema::table('schedule_blocks', function (Blueprint $table) {
            $table->string('tipo', 20)->default('cierre_consultorio')->after('id');
            $table->index('tipo');
        });

        DB::statement('ALTER TABLE schedule_blocks ALTER COLUMN tipo DROP DEFAULT');
        DB::statement("ALTER TABLE schedule_blocks ADD CONSTRAINT schedule_blocks_tipo_check CHECK (tipo IN ('cierre_consultorio', 'ausencia_medico'))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE schedule_blocks DROP CONSTRAINT IF EXISTS schedule_blocks_tipo_check');

        Schema::table('schedule_blocks', function (Blueprint $table) {
            $table->dropIndex(['tipo']);
            $table->dropColumn('tipo');
        });
    }
};
