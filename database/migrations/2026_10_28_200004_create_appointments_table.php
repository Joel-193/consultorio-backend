<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('registrado_por')->constrained('users')->restrictOnDelete();
            $table->date('fecha');
            $table->time('hora');
            $table->text('motivo')->nullable();
            $table->enum('estado', ['programada', 'atendida', 'cancelada', 'no_asistio'])->default('programada');
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->index(['fecha', 'estado']);
            $table->index('patient_id');
        });

        DB::statement("CREATE UNIQUE INDEX appointments_programada_slot_unique ON appointments (fecha, hora) WHERE estado = 'programada'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
