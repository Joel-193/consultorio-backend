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
        Schema::create('prenatal_controls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pregnancy_id')->constrained()->restrictOnDelete();
            $table->foreignId('consultation_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->date('fecha');
            $table->unsignedTinyInteger('semanas_gestacion');
            $table->decimal('peso', 5, 2)->nullable();
            $table->unsignedSmallInteger('presion_sistolica')->nullable();
            $table->unsignedSmallInteger('presion_diastolica')->nullable();
            $table->decimal('altura_uterina', 4, 1)->nullable();
            $table->unsignedSmallInteger('fcf')->nullable();
            $table->boolean('movimientos_fetales')->nullable();
            $table->boolean('edema')->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['pregnancy_id', 'fecha']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('prenatal_controls');
    }
};
