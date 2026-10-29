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
    Appointment::factory()->create(['fecha' => '2026-11-07', 'hora' => '10:00']);
    Sanctum::actingAs(User::factory()->create(['rol' => $rol]));

    $this->getJson('/api/schedule/available-slots?date=2026-11-07')
        ->assertOk()
        ->assertJsonPath('data.fecha', '2026-11-07')
        ->assertJsonPath('data.duracion_cita', 30)
        ->assertJsonPath('data.horarios', ['09:00', '09:30', '10:30', '11:00', '11:30', '12:00', '12:30'])
        ->assertJsonPath('data.mensaje', null);
})->with(['secretaria', 'medico', 'admin']);

it('returns no slots and the reason when the clinic does not attend', function () {
    ScheduleBlock::factory()->create(['fecha_inicio' => '2026-12-25', 'fecha_fin' => '2026-12-25', 'motivo' => 'Navidad']);
    Sanctum::actingAs(User::factory()->secretaria()->create());

    $this->getJson('/api/schedule/available-slots?date=2026-12-25')
        ->assertOk()
        ->assertJsonPath('data.horarios', [])
        ->assertJsonPath('data.mensaje', 'El consultorio no atiende el 2026-12-25: Navidad');
});

it('returns 422 without a valid date', function () {
    Sanctum::actingAs(User::factory()->secretaria()->create());

    $this->getJson('/api/schedule/available-slots?date=07/11/2026')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('date');
});
