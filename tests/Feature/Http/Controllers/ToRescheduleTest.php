<?php

use App\Models\Appointment;
use App\Models\BusinessHour;
use App\Models\ScheduleBlock;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-11-02 08:00'); // Monday
    $this->secretaria = User::factory()->secretaria()->create();
    BusinessHour::factory()->create(['dia_semana' => 1, 'hora_inicio' => '09:00', 'hora_fin' => '13:00']);
    BusinessHour::factory()->create(['dia_semana' => 2, 'hora_inicio' => '09:00', 'hora_fin' => '13:00']);

    $cita = fn (string $fecha, string $hora) => Appointment::factory()->create(['registrado_por' => $this->secretaria->id, 'fecha' => $fecha, 'hora_inicio' => $hora]);
    $this->enHorario = $cita('2026-11-09', '10:00');
    $this->fueraDeHorario = $cita('2026-11-09', '15:00');
    $this->sinTurno = $cita('2026-11-11', '10:00'); // Wednesday
    $this->bloqueada = $cita('2026-11-10', '10:00');
    $this->pasada = Appointment::factory()->create(['registrado_por' => $this->secretaria->id, 'fecha' => '2026-10-27', 'hora_inicio' => '15:00']);
    ScheduleBlock::factory()->create(['fecha_inicio' => '2026-11-10', 'fecha_fin' => '2026-11-10', 'motivo' => 'Feriado', 'registrado_por' => User::factory()->medico()]);
});

it('lists the pending appointments the agenda no longer allows, with the reason', function (string $rol) {
    Sanctum::actingAs(User::factory()->create(['rol' => $rol]));

    $response = $this->getJson('/api/appointments/to-reschedule')->assertOk();

    expect($response->json('data.*.id'))->toBe([$this->fueraDeHorario->id, $this->bloqueada->id, $this->sinTurno->id])
        ->and($response->json('data.*.motivo_reprogramar'))->toBe([
            'Fuera del horario de atención',
            'Día no laborable: Feriado',
            'Fuera del horario de atención',
        ])
        ->and($response->json('data.0.patient.id'))->toBe($this->fueraDeHorario->patient_id);
})->with(['secretaria', 'medico']);

it('forbids the admin', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->getJson('/api/appointments/to-reschedule')->assertForbidden();
});

it('drops an appointment once it is rescheduled or cancelled', function () {
    Sanctum::actingAs($this->secretaria);

    $this->putJson("/api/appointments/{$this->fueraDeHorario->id}", ['fecha' => '2026-11-09', 'hora_inicio' => '11:00', 'hora_fin' => '11:30'])->assertOk();
    $this->patchJson("/api/appointments/{$this->bloqueada->id}/status", ['estado' => 'cancelada'])->assertOk();

    expect($this->getJson('/api/appointments/to-reschedule')->json('data.*.id'))->toBe([$this->sinTurno->id]);
});
