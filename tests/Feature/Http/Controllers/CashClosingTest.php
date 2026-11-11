<?php

use App\Models\Consultation;
use App\Models\Payment;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-11-10 18:00');
    Sanctum::actingAs(User::factory()->secretaria()->create());
});

it('totals the day by method and leaves voided payments apart', function () {
    $first = Payment::factory()->create(['monto' => 40, 'fecha_pago' => '2026-11-10 09:00']);
    Payment::factory()->create(['monto' => 25.1, 'fecha_pago' => '2026-11-10 11:00']);
    Payment::factory()->transferencia()->create(['monto' => 50, 'fecha_pago' => '2026-11-10 10:00']);
    Payment::factory()->pendiente()->create(['monto' => 80, 'fecha_pago' => '2026-11-10 12:00']);
    Payment::factory()->anulado()->create(['monto' => 40, 'fecha_pago' => '2026-11-10 09:30']);
    Payment::factory()->create(['monto' => 99, 'fecha_pago' => '2026-11-09 17:00']);

    $this->getJson('/api/cash-closing')
        ->assertOk()
        ->assertJsonPath('data.fecha', '2026-11-10')
        ->assertJsonPath('data.efectivo', ['cantidad' => 2, 'total' => 65.1])
        ->assertJsonPath('data.transferencias_confirmadas', ['cantidad' => 1, 'total' => 50])
        ->assertJsonPath('data.transferencias_pendientes', ['cantidad' => 1, 'total' => 80])
        ->assertJsonPath('data.anulados', ['cantidad' => 1, 'total' => 40])
        ->assertJsonPath('data.total_cobrado', 115.1)
        ->assertJsonCount(5, 'data.pagos')
        ->assertJsonPath('data.pagos.0.id', $first->id);
});

it('closes a past day and rejects a future one', function () {
    Payment::factory()->create(['monto' => 99, 'fecha_pago' => '2026-11-09 17:00']);

    $this->getJson('/api/cash-closing?date=2026-11-09')->assertJsonPath('data.total_cobrado', 99);
    $this->getJson('/api/cash-closing?date=2026-11-11')
        ->assertUnprocessable()
        ->assertJsonPath('errors.date.0', 'No se puede consultar el cierre de caja de un día futuro.');
});

it('returns zero totals for a day without payments', function () {
    $this->getJson('/api/cash-closing?date=2026-11-01')
        ->assertJsonPath('data.efectivo', ['cantidad' => 0, 'total' => 0])
        ->assertJsonPath('data.total_cobrado', 0)
        ->assertJsonCount(0, 'data.pagos');
});

it('shows the physician whether each consultation was paid', function () {
    $medico = User::factory()->medico()->create();
    $paid = Consultation::factory()->create(['medico_id' => $medico->id]);
    $pending = Consultation::factory()->create(['medico_id' => $medico->id]);
    $unpaid = Consultation::factory()->create(['medico_id' => $medico->id]);
    Payment::factory()->for($paid->patient)->create(['consultation_id' => $paid->id]);
    Payment::factory()->for($pending->patient)->pendiente()->create(['consultation_id' => $pending->id]);
    Payment::factory()->for($unpaid->patient)->anulado()->create(['consultation_id' => $unpaid->id]);
    Sanctum::actingAs($medico);

    $this->getJson("/api/consultations/{$paid->id}")->assertJsonPath('data.estado_pago', 'pagado');
    $this->getJson("/api/consultations/{$pending->id}")->assertJsonPath('data.estado_pago', 'pendiente');
    $this->getJson("/api/consultations/{$unpaid->id}")->assertJsonPath('data.estado_pago', 'sin_pago');
});
