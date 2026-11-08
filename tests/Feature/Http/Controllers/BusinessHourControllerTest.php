<?php

use App\Models\Appointment;
use App\Models\BusinessHour;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;

/**
 * @return array<int, int>
 */
function affectedIds(TestResponse $response): array
{
    return array_column($response->json('citas_afectadas'), 'id');
}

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

it('allows up to the maximum of shifts per day and rejects one more', function () {
    foreach (range(0, BusinessHour::MAX_TURNOS_POR_DIA - 2) as $i) {
        BusinessHour::factory()->create(['dia_semana' => 1, 'hora_inicio' => sprintf('%02d:00', 6 + $i), 'hora_fin' => sprintf('%02d:30', 6 + $i)]);
    }
    Sanctum::actingAs(User::factory()->medico()->create());

    $this->postJson('/api/schedule/hours', ['dia_semana' => 1, 'hora_inicio' => '20:00', 'hora_fin' => '21:00'])->assertCreated();

    $this->postJson('/api/schedule/hours', ['dia_semana' => 1, 'hora_inicio' => '21:00', 'hora_fin' => '22:00'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['dia_semana' => 'El lunes ya tiene '.BusinessHour::MAX_TURNOS_POR_DIA.' turnos de atención.']);
});

it('returns 422 for overlapping shifts on the same day', function (string $inicio, string $fin) {
    BusinessHour::factory()->create(['dia_semana' => 3]);
    BusinessHour::factory()->create(['dia_semana' => 4, 'hora_inicio' => '12:00', 'hora_fin' => '14:00']);
    Sanctum::actingAs(User::factory()->medico()->create());

    $this->postJson('/api/schedule/hours', ['dia_semana' => 3, 'hora_inicio' => $inicio, 'hora_fin' => $fin])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['hora_inicio' => 'El turno se cruza con el de 09:00 a 13:00 del miércoles.']);
})->with([
    'overlaps the end' => ['12:00', '14:00'],
    'overlaps the start' => ['08:00', '09:30'],
    'inside' => ['10:00', '11:00'],
    'contains it' => ['08:00', '14:00'],
]);

it('accepts a shift that starts exactly when another ends', function () {
    BusinessHour::factory()->create(['dia_semana' => 3]);
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson('/api/schedule/hours', ['dia_semana' => 3, 'hora_inicio' => '13:00', 'hora_fin' => '14:00'])->assertCreated();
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

    $this->deleteJson("/api/schedule/hours/{$shift->id}")
        ->assertOk()
        ->assertExactJson(['citas_afectadas' => []]);

    $this->assertModelMissing($shift);
});

it('returns 403 when the secretary changes the business hours', function () {
    $shift = BusinessHour::factory()->create();
    Sanctum::actingAs(User::factory()->secretaria()->create());

    $this->postJson('/api/schedule/hours', ['dia_semana' => 7, 'hora_inicio' => '09:00', 'hora_fin' => '12:00'])->assertForbidden();
    $this->deleteJson("/api/schedule/hours/{$shift->id}")->assertForbidden();

    $this->assertModelExists($shift);
});

describe('citas_afectadas', function () {
    beforeEach(function () {
        $this->travelTo('2026-11-02 08:00'); // Monday
        $this->morning = BusinessHour::factory()->create(['dia_semana' => 1, 'hora_inicio' => '09:00', 'hora_fin' => '13:00']);
        $this->afternoon = BusinessHour::factory()->create(['dia_semana' => 1, 'hora_inicio' => '15:00', 'hora_fin' => '19:00']);
        $this->medico = User::factory()->medico()->create();
    });

    it('returns on delete only the scheduled appointments that the shift covered', function () {
        $affected = Appointment::factory()->create(['fecha' => '2026-11-09', 'hora_inicio' => '10:00']);
        $laterWeek = Appointment::factory()->create(['fecha' => '2027-03-01', 'hora_inicio' => '12:30']);
        Appointment::factory()->create(['fecha' => '2026-11-09', 'hora_inicio' => '16:00']);
        Appointment::factory()->create(['fecha' => '2026-11-10', 'hora_inicio' => '10:00']);
        Appointment::factory()->cancelada()->create(['fecha' => '2026-11-16', 'hora_inicio' => '10:00']);
        Sanctum::actingAs($this->medico);

        $response = $this->deleteJson("/api/schedule/hours/{$this->morning->id}")->assertOk();

        expect(affectedIds($response))->toBe([$affected->id, $laterWeek->id]);
        $this->assertModelMissing($this->morning);
    });

    it('does not report appointments that had already passed', function () {
        $this->travelTo('2026-11-02 12:00');
        Appointment::factory()->create(['fecha' => '2026-10-26', 'hora_inicio' => '10:00']);
        Appointment::factory()->create(['fecha' => '2026-11-02', 'hora_inicio' => '10:00']);
        $inProgress = Appointment::factory()->create(['fecha' => '2026-11-02', 'hora_inicio' => '11:45']);
        $upcoming = Appointment::factory()->create(['fecha' => '2026-11-02', 'hora_inicio' => '12:30']);
        Sanctum::actingAs($this->medico);

        $response = $this->deleteJson("/api/schedule/hours/{$this->morning->id}")->assertOk();

        expect(affectedIds($response))->toBe([$inProgress->id, $upcoming->id]);
    });

    it('does not repeat appointments that were already outside the business hours', function () {
        Appointment::factory()->create(['fecha' => '2026-11-09', 'hora_inicio' => '07:00']);
        Sanctum::actingAs($this->medico);

        $this->deleteJson("/api/schedule/hours/{$this->morning->id}")
            ->assertOk()
            ->assertJsonPath('citas_afectadas', []);
    });

    it('returns on update the appointments left out when the hours change on the same day', function () {
        Appointment::factory()->create(['fecha' => '2026-11-09', 'hora_inicio' => '11:30']);
        $endsLate = Appointment::factory()->create(['fecha' => '2026-11-09', 'hora_inicio' => '12:00']);
        Sanctum::actingAs($this->medico);

        $response = $this->putJson("/api/schedule/hours/{$this->morning->id}", ['dia_semana' => 1, 'hora_inicio' => '09:00', 'hora_fin' => '12:00'])
            ->assertOk()
            ->assertJsonPath('data.hora_fin', '12:00');

        expect(affectedIds($response))->toBe([$endsLate->id]);
        expect($this->morning->fresh()->hora_fin)->toStartWith('12:00');
    });

    it('returns no appointments when the update keeps them inside the shift', function () {
        Appointment::factory()->create(['fecha' => '2026-11-09', 'hora_inicio' => '10:00']);
        Sanctum::actingAs($this->medico);

        $this->putJson("/api/schedule/hours/{$this->morning->id}", ['dia_semana' => 1, 'hora_inicio' => '08:00', 'hora_fin' => '14:00'])
            ->assertOk()
            ->assertJsonPath('citas_afectadas', []);
    });

    it('checks the previous weekday when the shift moves to another day', function () {
        $previousDay = Appointment::factory()->create(['fecha' => '2026-11-09', 'hora_inicio' => '10:00']);
        Appointment::factory()->create(['fecha' => '2026-11-09', 'hora_inicio' => '16:00']);
        Appointment::factory()->create(['fecha' => '2026-11-14', 'hora_inicio' => '10:00']);
        Sanctum::actingAs($this->medico);

        $response = $this->putJson("/api/schedule/hours/{$this->morning->id}", ['dia_semana' => 6, 'hora_inicio' => '09:00', 'hora_fin' => '13:00'])
            ->assertOk()
            ->assertJsonPath('data.dia_semana', 6);

        expect(affectedIds($response))->toBe([$previousDay->id]);
    });

    it('filters the appointment by role on update and delete', function (string $method, array $payload) {
        $patient = Patient::factory()->create(['cedula' => '1312345679']);
        $appointment = Appointment::factory()->for($patient)->create(['fecha' => '2026-11-09', 'hora_inicio' => '10:00', 'motivo' => 'Motivo reservado']);

        Sanctum::actingAs(User::factory()->admin()->create());
        $response = $this->json($method, "/api/schedule/hours/{$this->morning->id}", $payload)->assertOk();

        expect($response->json('citas_afectadas'))->toBe([['id' => $appointment->id, 'fecha' => '2026-11-09', 'hora_inicio' => '10:00', 'hora_fin' => '10:30']])
            ->and($response->getContent())->not->toContain('Motivo reservado')
            ->not->toContain('1312345679');
    })->with([
        'PUT' => ['PUT', ['dia_semana' => 2, 'hora_inicio' => '09:00', 'hora_fin' => '13:00']],
        'DELETE' => ['DELETE', []],
    ]);

    it('sends the physician the complete appointment', function () {
        $patient = Patient::factory()->create(['cedula' => '1312345679']);
        Appointment::factory()->for($patient)->create(['fecha' => '2026-11-09', 'hora_inicio' => '10:00', 'motivo' => 'Motivo reservado']);
        Sanctum::actingAs($this->medico);

        $this->deleteJson("/api/schedule/hours/{$this->morning->id}")
            ->assertOk()
            ->assertJsonPath('citas_afectadas.0.motivo', 'Motivo reservado')
            ->assertJsonPath('citas_afectadas.0.patient.cedula', '1312345679');
    });

    it('returns 403 when the secretary updates a shift', function () {
        Sanctum::actingAs(User::factory()->secretaria()->create());

        $this->putJson("/api/schedule/hours/{$this->morning->id}", ['dia_semana' => 1, 'hora_inicio' => '09:00', 'hora_fin' => '12:00'])
            ->assertForbidden();

        expect($this->morning->fresh()->hora_fin)->toStartWith('13:00');
    });
});
