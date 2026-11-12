<?php

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Run a statement that must fail inside a savepoint, so the test transaction survives the error.
 */
function failing(Closure $statement): Closure
{
    return fn () => DB::transaction($statement);
}

/**
 * PostgreSQL objects of the `create_report_functions_and_payments_trigger` migration,
 * called directly (the endpoints that use them are covered by their own tests).
 */
describe('trg_pagos_inmutables', function () {
    it('never lets a payment be deleted', function () {
        $payment = Payment::factory()->create();

        expect(failing(fn () => $payment->delete()))->toThrow(QueryException::class, 'Los pagos no se eliminan');
        expect(Payment::count())->toBe(1);
    });

    it('keeps the receipt data of a registered payment', function (array $change) {
        $payment = Payment::factory()->create(['monto' => 40]);

        expect(failing(fn () => $payment->update($change)))->toThrow(QueryException::class, 'Un pago registrado no cambia');
    })->with([
        'amount' => [['monto' => 1]],
        'receipt number' => [['numero_recibo' => 999]],
        'date' => [['fecha_pago' => '2020-01-01 10:00']],
    ]);

    it('lets a payment be confirmed and voided, but not reactivated', function () {
        $user = User::factory()->secretaria()->create();
        $payment = Payment::factory()->pendiente()->create();

        $payment->confirm($user);
        $payment->void($user, 'Cobro duplicado.');
        expect($payment->fresh()->estado)->toBe(PaymentStatus::Anulado);

        expect(failing(fn () => DB::update("UPDATE payments SET estado = 'pagado', anulado_por = NULL, anulado_en = NULL, motivo_anulacion = NULL WHERE id = ?", [$payment->id])))
            ->toThrow(QueryException::class, 'Un pago anulado no se puede reactivar');
    });
});

describe('fn_ingresos_por_periodo', function () {
    it('rejects an unknown grouping and a reversed range', function () {
        expect(failing(fn () => DB::select("SELECT * FROM fn_ingresos_por_periodo('2026-11-01', '2026-11-30', 'semana')")))
            ->toThrow(QueryException::class, 'Agrupación no válida');
        expect(failing(fn () => DB::select("SELECT * FROM fn_ingresos_por_periodo('2026-11-30', '2026-11-01', 'dia')")))
            ->toThrow(QueryException::class, 'anterior a la inicial');
    });

    it('counts a payment at the last second of the range and none after it', function () {
        Payment::factory()->create(['monto' => 10, 'fecha_pago' => '2026-11-30 23:59:59']);
        Payment::factory()->create(['monto' => 20, 'fecha_pago' => '2026-12-01 00:00:00']);

        $rows = DB::select("SELECT * FROM fn_ingresos_por_periodo('2026-11-15', '2026-11-30', 'mes')");

        expect($rows)->toHaveCount(1)
            ->and($rows[0]->periodo)->toBe('2026-11-01')
            ->and((float) $rows[0]->total_cobrado)->toBe(10.0);
    });
});
