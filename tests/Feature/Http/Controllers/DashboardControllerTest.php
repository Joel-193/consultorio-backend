<?php

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-11-10 18:00');
});

it('summarizes today, the month and the last six months', function (string $role) {
    Sanctum::actingAs(User::factory()->{$role}()->create());
    $old = Patient::factory()->create(['created_at' => '2026-10-05 10:00']);
    Patient::factory()->count(2)->create();
    Patient::factory()->create()->delete();
    Appointment::factory()->for($old)->create(['fecha' => '2026-11-10']);
    Appointment::factory()->for($old)->atendida()->create(['fecha' => '2026-11-10']);
    Appointment::factory()->for($old)->cancelada()->create(['fecha' => '2026-11-10']);
    Appointment::factory()->for($old)->noAsistio()->create(['fecha' => '2026-11-03']);
    Payment::factory()->for($old)->create(['monto' => 40, 'fecha_pago' => '2026-11-10 09:00']);
    Payment::factory()->for($old)->create(['monto' => 60, 'fecha_pago' => '2026-11-02 09:00']);
    Payment::factory()->for($old)->pendiente()->create(['monto' => 25, 'fecha_pago' => '2026-11-10 10:00']);
    Payment::factory()->for($old)->create(['monto' => 80, 'fecha_pago' => '2026-06-15 09:00']);
    Payment::factory()->for($old)->create(['monto' => 99, 'fecha_pago' => '2026-05-31 09:00']);

    $this->getJson('/api/dashboard')
        ->assertOk()
        ->assertJsonPath('data.fecha', '2026-11-10')
        ->assertJsonPath('data.resumen', [
            'citas_hoy' => 2,
            'citas_atendidas_hoy' => 1,
            'citas_programadas_hoy' => 1,
            'pacientes_activos' => 3,
            'pacientes_nuevos_mes' => 2,
            'ingresos_hoy' => 40,
            'ingresos_mes' => 100,
            'transferencias_pendientes' => 1,
            'monto_pendiente' => 25,
        ])
        ->assertJsonPath('data.citas_por_estado_mes', [
            ['estado' => 'programada', 'cantidad' => 1],
            ['estado' => 'atendida', 'cantidad' => 1],
            ['estado' => 'no_asistio', 'cantidad' => 1],
            ['estado' => 'cancelada', 'cantidad' => 1],
        ])
        ->assertJsonCount(6, 'data.ingresos_ultimos_meses')
        ->assertJsonPath('data.ingresos_ultimos_meses.0', ['periodo' => '2026-06-01', 'total_cobrado' => 80])
        ->assertJsonPath('data.ingresos_ultimos_meses.5', ['periodo' => '2026-11-01', 'total_cobrado' => 100]);
})->with(['admin', 'medico']);

it('keeps the secretary out of the income summary (B-08)', function () {
    Sanctum::actingAs(User::factory()->secretaria()->create());

    $this->getJson('/api/dashboard')->assertForbidden();
});

it('shows zeros and empty lists for a day and a month without activity', function () {
    $this->travelTo('2026-12-01 09:00');
    Sanctum::actingAs(User::factory()->medico()->create());
    Payment::factory()->create(['monto' => 50, 'fecha_pago' => '2026-11-20 10:00']);

    $this->getJson('/api/dashboard')
        ->assertOk()
        ->assertJsonPath('data.fecha', '2026-12-01')
        ->assertJsonPath('data.resumen.citas_hoy', 0)
        ->assertJsonPath('data.resumen.ingresos_hoy', 0)
        ->assertJsonPath('data.resumen.ingresos_mes', 0)
        ->assertJsonPath('data.resumen.monto_pendiente', 0)
        ->assertJsonPath('data.citas_por_estado_mes', [
            ['estado' => 'programada', 'cantidad' => 0],
            ['estado' => 'atendida', 'cantidad' => 0],
            ['estado' => 'no_asistio', 'cantidad' => 0],
            ['estado' => 'cancelada', 'cantidad' => 0],
        ])
        ->assertJsonCount(6, 'data.ingresos_ultimos_meses')
        ->assertJsonPath('data.ingresos_ultimos_meses.4', ['periodo' => '2026-11-01', 'total_cobrado' => 50])
        ->assertJsonPath('data.ingresos_ultimos_meses.5', ['periodo' => '2026-12-01', 'total_cobrado' => 0]);
});
