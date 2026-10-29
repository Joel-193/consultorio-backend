<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('consultations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('appointment_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->foreignId('medico_id')->constrained('users')->restrictOnDelete();
            $table->date('fecha');
            $table->text('motivo');
            $table->text('examen_fisico')->nullable();
            $table->text('diagnostico');
            $table->string('cie10', 10)->nullable();
            $table->text('tratamiento')->nullable();
            $table->text('indicaciones')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['patient_id', 'fecha']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('consultations');
    }
};
