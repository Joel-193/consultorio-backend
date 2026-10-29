<?php

use App\Models\BusinessHour;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('returns 401 when no token is provided', function () {
    $this->getJson('/api/schedule/hours')->assertUnauthorized();
});

it('lists the shifts ordered by weekday to the secretary', function () {
    BusinessHour::factory()->create(['dia_semana' => 6]);
    BusinessHour::factory()->tarde()->create(['dia_semana' => 1]);
    BusinessHour::factory()->create(['dia_semana' => 1]);
    Sanctum::actingAs(User::factory()->secretaria()->create());

    $response = $this->getJson('/api/schedule/hours')->assertOk();

    expect($response->json('data.*.dia'))->toBe(['lunes', 'lunes', 'sábado'])
        ->and($response->json('data.*.hora_inicio'))->toBe(['09:00', '15:00', '09:00']);
});

it('creates a second shift on the same day', function (string $rol) {
    BusinessHour::factory()->create(['dia_semana' => 2]);
    Sanctum::actingAs(User::factory()->create(['rol' => $rol]));

    $this->postJson('/api/schedule/hours', ['dia_semana' => 2, 'hora_inicio' => '15:00', 'hora_fin' => '19:00'])
        ->assertCreated()
        ->assertJsonPath('data.dia', 'martes')
        ->assertJsonPath('data.hora_fin', '19:00');

    expect(BusinessHour::where('dia_semana', 2)->count())->toBe(2);
})->with(['admin', 'medico']);

it('returns 422 for a third shift or overlapping shifts', function () {
    BusinessHour::factory()->create(['dia_semana' => 1]);
    BusinessHour::factory()->tarde()->create(['dia_semana' => 1]);
    BusinessHour::factory()->create(['dia_semana' => 3]);
    Sanctum::actingAs(User::factory()->medico()->create());

    $this->postJson('/api/schedule/hours', ['dia_semana' => 1, 'hora_inicio' => '19:00', 'hora_fin' => '20:00'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['dia_semana' => 'El lunes ya tiene 2 turnos de atención.']);

    $this->postJson('/api/schedule/hours', ['dia_semana' => 3, 'hora_inicio' => '12:00', 'hora_fin' => '14:00'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['hora_inicio' => 'El turno se cruza con el de 09:00 a 13:00 del miércoles.']);
});

it('returns 422 for an invalid weekday or an end before the start', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson('/api/schedule/hours', ['dia_semana' => 8, 'hora_inicio' => '13:00', 'hora_fin' => '09:00'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'dia_semana' => 'El día de la semana debe estar entre 1 (lunes) y 7 (domingo).',
            'hora_fin' => 'La hora de fin debe ser posterior a la hora de inicio.',
        ]);
});

it('updates a shift without counting it against itself', function () {
    $shift = BusinessHour::factory()->create(['dia_semana' => 1]);
    BusinessHour::factory()->tarde()->create(['dia_semana' => 1]);
    Sanctum::actingAs(User::factory()->medico()->create());

    $this->putJson("/api/schedule/hours/{$shift->id}", ['dia_semana' => 1, 'hora_inicio' => '08:00', 'hora_fin' => '12:00'])
        ->assertOk()
        ->assertJsonPath('data.hora_inicio', '08:00');
});

it('deletes a shift', function () {
    $shift = BusinessHour::factory()->create();
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->deleteJson("/api/schedule/hours/{$shift->id}")->assertNoContent();

    $this->assertModelMissing($shift);
});

it('returns 403 when the secretary changes the business hours', function () {
    $shift = BusinessHour::factory()->create();
    Sanctum::actingAs(User::factory()->secretaria()->create());

    $this->postJson('/api/schedule/hours', ['dia_semana' => 7, 'hora_inicio' => '09:00', 'hora_fin' => '12:00'])->assertForbidden();
    $this->deleteJson("/api/schedule/hours/{$shift->id}")->assertForbidden();

    $this->assertModelExists($shift);
});
