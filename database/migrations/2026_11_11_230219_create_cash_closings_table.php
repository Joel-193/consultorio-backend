<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Snapshot of a day's cash closing, saved by the `sp_cerrar_caja` procedure when the
 * secretary closes the till: who closed it, when, and the totals at that moment. One row
 * per day; closing again replaces it.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('cash_closings', function (Blueprint $table) {
            $table->id();
            $table->date('fecha')->unique();
            $table->foreignId('cerrado_por')->constrained('users')->restrictOnDelete();
            $table->timestamp('cerrado_en');
            $table->unsignedInteger('efectivo_cantidad');
            $table->decimal('efectivo_total', 12, 2);
            $table->unsignedInteger('transferencias_cantidad');
            $table->decimal('transferencias_total', 12, 2);
            $table->unsignedInteger('pendientes_cantidad');
            $table->decimal('pendientes_total', 12, 2);
            $table->unsignedInteger('anulados_cantidad');
            $table->decimal('total_cobrado', 12, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cash_closings');
    }
};
