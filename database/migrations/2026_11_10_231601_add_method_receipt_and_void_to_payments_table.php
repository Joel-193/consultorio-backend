<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Payments in cash or by bank transfer, with a correlative receipt number that is never
 * reused, who confirmed a transfer and when, and the voiding data (payments are voided,
 * never deleted). `fecha_pago` becomes required: it is when the payment was registered.
 *
 * Existing rows are adapted: receipt numbers follow the id, pending payments become
 * transfers without a reference ("S/N") and voided ones take their notes as the reason.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedInteger('numero_recibo')->nullable()->after('id');
            $table->string('metodo_pago', 15)->default('efectivo')->after('monto');
            $table->string('referencia', 50)->nullable()->after('metodo_pago');
            $table->string('banco', 60)->nullable()->after('referencia');
            $table->foreignId('confirmado_por')->nullable()->after('fecha_pago')->constrained('users')->restrictOnDelete();
            $table->timestamp('confirmado_en')->nullable()->after('confirmado_por');
            $table->foreignId('anulado_por')->nullable()->after('confirmado_en')->constrained('users')->restrictOnDelete();
            $table->timestamp('anulado_en')->nullable()->after('anulado_por');
            $table->text('motivo_anulacion')->nullable()->after('anulado_en');
        });

        DB::statement('UPDATE payments p SET numero_recibo = n.rn FROM (SELECT id, row_number() OVER (ORDER BY id) AS rn FROM payments) n WHERE p.id = n.id');
        DB::statement('UPDATE payments SET fecha_pago = created_at WHERE fecha_pago IS NULL');
        DB::statement("UPDATE payments SET metodo_pago = 'transferencia', referencia = 'S/N' WHERE estado = 'pendiente'");
        DB::statement("UPDATE payments SET anulado_por = registrado_por, anulado_en = updated_at, motivo_anulacion = COALESCE(observaciones, 'Sin motivo registrado.') WHERE estado = 'anulado'");

        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedInteger('numero_recibo')->nullable(false)->change();
            $table->dateTime('fecha_pago')->nullable(false)->change();
            $table->unique('numero_recibo');
        });

        DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_metodo_pago_check CHECK (metodo_pago IN ('efectivo', 'transferencia'))");
        DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_referencia_check CHECK (metodo_pago <> 'transferencia' OR referencia IS NOT NULL)");
        DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_pendiente_check CHECK (estado <> 'pendiente' OR metodo_pago = 'transferencia')");
        DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_anulacion_check CHECK (
            (estado = 'anulado' AND anulado_por IS NOT NULL AND anulado_en IS NOT NULL AND motivo_anulacion IS NOT NULL)
            OR (estado <> 'anulado' AND anulado_por IS NULL AND anulado_en IS NULL AND motivo_anulacion IS NULL)
        )");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['metodo_pago', 'referencia', 'pendiente', 'anulacion'] as $check) {
            DB::statement("ALTER TABLE payments DROP CONSTRAINT payments_{$check}_check");
        }

        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['numero_recibo']);
            $table->dateTime('fecha_pago')->nullable()->change();
            $table->dropConstrainedForeignId('confirmado_por');
            $table->dropConstrainedForeignId('anulado_por');
            $table->dropColumn(['numero_recibo', 'metodo_pago', 'referencia', 'banco', 'confirmado_en', 'anulado_en', 'motivo_anulacion']);
        });
    }
};
