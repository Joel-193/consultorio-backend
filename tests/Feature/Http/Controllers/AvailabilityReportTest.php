<?php

use App\Enums\ScheduleBlockType;
use App\Models\Appointment;
use App\Models\BusinessHour;
use App\Models\ScheduleBlock;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-11-10 18:00');
    // Monday to Friday 09:00–13:00 and 15:00–19:00: 8 hours a day.
    foreach (range(1, 5) as $day) {
        BusinessHour::factory()->create(['dia_semana' => $day, 'hora_inicio' => '09:00', 'hora_fin' => '13:00']);
        BusinessHour::factory()->create(['dia_semana' => $day, 'hora_inicio' => '15:00', 'hora_fin' => '19:00']);
    }
    Sanctum::actingAs(User::factory()->medico()->create());
});

function block(string $tipo, string $from, string $to, ?string $start = null, ?string $end = null): ScheduleBlock
{
    return ScheduleBlock::factory()->create([
        'tipo' => $tipo, 'fecha_inicio' => $from, 'fecha_fin' => $to, 'hora_inicio' => $start, 'hora_fin' => $end, 'motivo' => 'Motivo',
    ])->refresh();
}

it('measures the shift hours lost per day without counting overlaps twice', function () {
    // Thursday 2026-11-12: absence 08:00–10:00 → only 09:00–10:00 is inside the shift.
    block(ScheduleBlockType::AusenciaMedico->value, '2026-11-12', '2026-11-12', '08:00', '10:00');
    // Friday 2026-11-13 closed all day, plus an absence the same afternoon: it counts as closure.
    block(ScheduleBlockType::CierreConsultorio->value, '2026-11-13', '2026-11-13');
    block(ScheduleBlockType::AusenciaMedico->value, '2026-11-13', '2026-11-13', '15:00', '17:00');

    $response = $this->getJson('/api/reports/availability?period=month&year=2026&month=11')
        ->assertOk()
        ->assertJsonPath('data.hasta', '2026-11-30')
        ->assertJsonCount(30, 'data.filas')
        ->assertJsonCount(30, 'data.dias')
        ->assertJsonPath('data.filas.11', ['periodo' => '2026-11-12', 'horas_turno' => 8, 'horas_cierre' => 0, 'horas_ausencia' => 1, 'citas_afectadas' => 0])
        ->assertJsonPath('data.filas.12.horas_cierre', 8)
        ->assertJsonPath('data.filas.12.horas_ausencia', 0)
        ->assertJsonPath('data.filas.14.horas_turno', 0)
        ->assertJsonPath('data.resumen.horas_turno', 168)
        ->assertJsonPath('data.resumen.horas_cierre', 8)
        ->assertJsonPath('data.resumen.horas_ausencia', 1)
        ->assertJsonPath('data.resumen.horas_disponibles', 159)
        ->assertJsonPath('data.resumen.porcentaje_disponible', 94.6)
        ->assertJsonPath('data.resumen.ausencias', 2)
        ->assertJsonPath('data.resumen.cierres', 1)
        ->assertJsonCount(3, 'data.bloqueos')
        ->assertJsonPath('data.bloqueos.0.horas_perdidas', 1)
        ->assertJsonPath('data.proxima_ausencia.fecha_inicio', '2026-11-12');

    expect($response->json('data.bloqueos.2.horas_perdidas'))->toEqual(2);
});

it('keeps how many scheduled appointments a block covered when it was registered', function () {
    Appointment::factory()->create(['fecha' => '2026-11-12', 'hora_inicio' => '09:00', 'hora_fin' => '09:30']);
    Appointment::factory()->create(['fecha' => '2026-11-12', 'hora_inicio' => '16:00', 'hora_fin' => '16:30']);
    Appointment::factory()->cancelada()->create(['fecha' => '2026-11-12', 'hora_inicio' => '10:00', 'hora_fin' => '10:30']);

    $block = block(ScheduleBlockType::AusenciaMedico->value, '2026-11-12', '2026-11-12', '09:00', '13:00');
    expect($block->citas_afectadas)->toBe(1);

    Appointment::query()->update(['estado' => 'cancelada']);
    $block->update(['motivo' => 'Otro motivo']);
    expect($block->refresh()->citas_afectadas)->toBe(1);

    $this->getJson('/api/reports/availability?period=year&year=2026')
        ->assertOk()
        ->assertJsonPath('data.agrupacion', 'mes')
        ->assertJsonCount(12, 'data.filas')
        ->assertJsonCount(365, 'data.dias')
        ->assertJsonPath('data.filas.10.citas_afectadas', 1)
        ->assertJsonPath('data.resumen.citas_afectadas', 1);
});

it('lets only the administrator and the physician see it, and prints it', function (string $role, int $status) {
    Sanctum::actingAs(User::factory()->{$role}()->create());

    $this->getJson('/api/reports/availability?period=year&year=2026')->assertStatus($status);
    $pdf = $this->get('/api/reports/availability/pdf?period=month&year=2026&month=12');
    $status === 200 ? $pdf->assertOk()->assertHeader('content-type', 'application/pdf') : $pdf->assertForbidden();
})->with([
    'admin' => ['admin', 200],
    'medico' => ['medico', 200],
    'secretaria' => ['secretaria', 403],
]);
