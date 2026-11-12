<?php

use App\Models\CashClosing;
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

it('closes the till with a snapshot of the totals and flags later changes', function () {
    Payment::factory()->create(['monto' => 40, 'fecha_pago' => '2026-11-10 09:00']);
    Payment::factory()->transferencia()->create(['monto' => 50, 'fecha_pago' => '2026-11-10 10:00']);
    $pending = Payment::factory()->pendiente()->create(['monto' => 30, 'fecha_pago' => '2026-11-10 11:00']);

    $this->getJson('/api/cash-closing')->assertJsonPath('data.cierre', null);

    $this->postJson('/api/cash-closing')
        ->assertOk()
        ->assertJsonPath('data.cierre.total_cobrado', 90)
        ->assertJsonPath('data.cierre.efectivo_total', 40)
        ->assertJsonPath('data.cierre.cerrado_en', '2026-11-10T23:00:00.000000Z')
        ->assertJsonPath('data.cierre.desactualizado', false);

    $this->assertDatabaseHas('cash_closings', [
        'fecha' => '2026-11-10', 'efectivo_cantidad' => 1, 'transferencias_cantidad' => 1,
        'pendientes_cantidad' => 1, 'pendientes_total' => 30, 'total_cobrado' => 90,
    ]);

    $pending->confirm(User::factory()->secretaria()->create());
    $this->getJson('/api/cash-closing')->assertJsonPath('data.cierre.desactualizado', true);

    $this->postJson('/api/cash-closing')->assertJsonPath('data.cierre.total_cobrado', 120)->assertJsonPath('data.cierre.desactualizado', false);
    expect(CashClosing::count())->toBe(1);
});

it('closes a past day but not a future one', function () {
    Payment::factory()->create(['monto' => 99, 'fecha_pago' => '2026-11-09 17:00']);

    $this->postJson('/api/cash-closing', ['date' => '2026-11-09'])->assertJsonPath('data.cierre.total_cobrado', 99);
    $this->postJson('/api/cash-closing', ['date' => '2026-11-11'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.date.0', 'No se puede cerrar la caja de un día futuro.');
});

it('lets only the secretary close the till', function (string $role) {
    Sanctum::actingAs(User::factory()->{$role}()->create());

    $this->postJson('/api/cash-closing')->assertForbidden();
    expect(CashClosing::count())->toBe(0);
})->with(['admin', 'medico']);

it('prints the cash closing of the day as a PDF', function () {
    Payment::factory()->create(['monto' => 40, 'fecha_pago' => '2026-11-10 09:00']);
    Payment::factory()->anulado()->create(['fecha_pago' => '2026-11-10 09:30']);

    $this->get('/api/cash-closing/pdf?date=2026-11-10')
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    Sanctum::actingAs(User::factory()->medico()->create());
    $this->getJson('/api/cash-closing/pdf')->assertForbidden();
});
