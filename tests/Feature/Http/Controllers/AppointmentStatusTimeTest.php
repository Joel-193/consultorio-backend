<?php

use App\Models\Appointment;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-11-09 10:30');
    Sanctum::actingAs(User::factory()->medico()->create());
});

it('allows marking as attended an appointment of today that has already started', function () {
    $appointment = Appointment::factory()->create(['fecha' => '2026-11-09', 'hora_inicio' => '10:00', 'hora_fin' => '10:45']);

    $this->patchJson("/api/appointments/{$appointment->id}/status", ['estado' => 'atendida'])->assertOk();
});

it('refuses marking as attended or no-show an appointment of today that has not started', function () {
    $appointment = Appointment::factory()->create(['fecha' => '2026-11-09', 'hora_inicio' => '11:00', 'hora_fin' => '11:30']);

    $this->patchJson("/api/appointments/{$appointment->id}/status", ['estado' => 'atendida'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('estado');
    $this->patchJson("/api/appointments/{$appointment->id}/status", ['estado' => 'no_asistio'])
        ->assertUnprocessable();
});

it('still allows cancelling an appointment of today before it starts', function () {
    $appointment = Appointment::factory()->create(['fecha' => '2026-11-09', 'hora_inicio' => '11:00', 'hora_fin' => '11:30']);

    $this->patchJson("/api/appointments/{$appointment->id}/status", ['estado' => 'cancelada'])->assertOk();
});
