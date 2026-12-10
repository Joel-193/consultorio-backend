<?php

use App\Models\Appointment;
use App\Models\ScheduleBlock;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-11-02 08:00');
    seedBusinessHours();
});

it('returns 401 when no token is provided', function () {
    $this->getJson('/api/schedule/available-slots?date=2026-11-07')->assertUnauthorized();
});

it('returns the free slots of the day', function (string $rol) {
    Appointment::factory()->create(['fecha' => '2026-11-07', 'hora_inicio' => '10:00']);
    Sanctum::actingAs(User::factory()->create(['rol' => $rol]));

    $this->getJson('/api/schedule/available-slots?date=2026-11-07')
        ->assertOk()
        ->assertJsonPath('data.fecha', '2026-11-07')
        ->assertJsonPath('data.duracion_cita', 30)
        ->assertJsonPath('data.paso_minutos', 15)
        ->assertJsonPath('data.duracion_minima', 15)
        ->assertJsonPath('data.horarios', ['09:00', '09:15', '09:30', '09:45', '10:30', '10:45', '11:00', '11:15', '11:30', '11:45', '12:00', '12:15', '12:30', '12:45'])
        ->assertJsonPath('data.intervalos', [['inicio' => '09:00', 'fin' => '10:00'], ['inicio' => '10:30', 'fin' => '13:00']])
        ->assertJsonPath('data.mensaje', null);
})->with(['secretaria', 'medico', 'admin']);

it('frees the range of the appointment being edited', function () {
    $appointment = Appointment::factory()->create(['fecha' => '2026-11-07', 'hora_inicio' => '10:00']);
    Sanctum::actingAs(User::factory()->secretaria()->create());

    $this->getJson("/api/schedule/available-slots?date=2026-11-07&ignore_appointment_id={$appointment->id}")
        ->assertOk()
        ->assertJsonPath('data.intervalos', [['inicio' => '09:00', 'fin' => '13:00']]);
});

it('returns no slots and the reason when the clinic does not attend', function () {
    ScheduleBlock::factory()->create(['fecha_inicio' => '2026-12-25', 'fecha_fin' => '2026-12-25', 'motivo' => 'Navidad']);
    Sanctum::actingAs(User::factory()->secretaria()->create());

    $this->getJson('/api/schedule/available-slots?date=2026-12-25')
        ->assertOk()
        ->assertJsonPath('data.horarios', [])
        ->assertJsonPath('data.mensaje', 'El consultorio no atiende el 25/12/2026: Navidad');
});

it('returns 422 without a valid date', function () {
    Sanctum::actingAs(User::factory()->secretaria()->create());

    $this->getJson('/api/schedule/available-slots?date=07/11/2026')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('date');
});

it('answers the free slots of a day with a partial block and no appointments (B-22)', function () {
    ScheduleBlock::factory()->ausencia(User::factory()->medico()->create())->parcial('10:00', '11:00')->create([
        'fecha_inicio' => '2026-11-07',
        'fecha_fin' => '2026-11-07',
    ]);
    Sanctum::actingAs(User::factory()->secretaria()->create());

    $this->getJson('/api/schedule/available-slots?date=2026-11-07')
        ->assertOk()
        ->assertJsonPath('data.intervalos', [['inicio' => '09:00', 'fin' => '10:00'], ['inicio' => '11:00', 'fin' => '13:00']]);
});
