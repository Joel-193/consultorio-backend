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
        Schema::create('medical_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->unique()->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('menarquia')->nullable();
            $table->string('ciclos')->nullable();
            $table->unsignedTinyInteger('gestas')->default(0);
            $table->unsignedTinyInteger('partos')->default(0);
            $table->unsignedTinyInteger('abortos')->default(0);
            $table->unsignedTinyInteger('cesareas')->default(0);
            $table->date('fum')->nullable();
            $table->string('metodo_anticonceptivo')->nullable();
            $table->date('ultimo_pap')->nullable();
            $table->text('alergias')->nullable();
            $table->text('antecedentes_patologicos')->nullable();
            $table->text('antecedentes_familiares')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('medical_histories');
    }
};
