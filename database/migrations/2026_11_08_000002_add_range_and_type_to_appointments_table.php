<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Appointments get a start and an end instead of a fixed length, plus an optional
     * consultation type. Existing appointments keep their start, end 30 minutes later
     * (the fixed length they had) and have no type.
     */
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->renameColumn('hora', 'hora_inicio');
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->time('hora_fin')->nullable()->after('hora_inicio');
            $table->foreignId('consultation_type_id')->nullable()->after('registrado_por')->constrained()->restrictOnDelete();
        });

        DB::statement("UPDATE appointments SET hora_fin = hora_inicio + INTERVAL '30 minutes'");

        Schema::table('appointments', function (Blueprint $table) {
            $table->time('hora_fin')->nullable(false)->change();
        });

        DB::statement('ALTER TABLE appointments ADD CONSTRAINT appointments_horas_check CHECK (hora_fin > hora_inicio)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE appointments DROP CONSTRAINT IF EXISTS appointments_horas_check');

        Schema::table('appointments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('consultation_type_id');
            $table->dropColumn('hora_fin');
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->renameColumn('hora_inicio', 'hora');
        });
    }
};
