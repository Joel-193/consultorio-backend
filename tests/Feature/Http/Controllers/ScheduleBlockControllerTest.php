<?php

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\ScheduleBlock;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-11-02 08:00');
    $this->medico = User::factory()->medico()->create();
});

it('returns 401 when no token is provided', function () {
    $this->getJson('/api/schedule/blocks')->assertUnauthorized();
});

describe('index', function () {
    it('lists current and future blocks to the secretary', function () {
        ScheduleBlock::factory()->create(['fecha_inicio' => '2026-10-01', 'fecha_fin' => '2026-10-02']);
        $current = ScheduleBlock::factory()->create(['fecha_inicio' => '2026-10-30', 'fecha_fin' => '2026-11-03']);
        $future = ScheduleBlock::factory()->create(['fecha_inicio' => '2026-12-25', 'fecha_fin' => '2026-12-25']);
        Sanctum::actingAs(User::factory()->secretaria()->create());

        $response = $this->getJson('/api/schedule/blocks')->assertOk();

        expect($response->json('data.*.id'))->toBe([$current->id, $future->id]);
    });

    it('filters by date range', function () {
        $inRange = ScheduleBlock::factory()->create(['fecha_inicio' => '2026-11-10', 'fecha_fin' => '2026-11-12']);
        ScheduleBlock::factory()->create(['fecha_inicio' => '2026-12-25', 'fecha_fin' => '2026-12-25']);
        Sanctum::actingAs($this->medico);

        $this->getJson('/api/schedule/blocks?from=2026-11-01&to=2026-11-30')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $inRange->id);
    });
});

describe('store', function () {
    it('creates a full-day block registered by the current user', function () {
        Sanctum::actingAs($this->medico);

        $this->postJson('/api/schedule/blocks', ['fecha_inicio' => '2026-12-25', 'fecha_fin' => '2026-12-25', 'motivo' => 'Navidad'])
            ->assertCreated()
            ->assertJsonPath('data.dia_completo', true)
            ->assertJsonPath('data.registrado_por.id', $this->medico->id)
            ->assertJsonPath('citas_afectadas', []);
    });

    it('creates the block anyway and returns the scheduled appointments to reschedule', function () {
        $affected = Appointment::factory()->create(['fecha' => '2026-11-12', 'hora_inicio' => '16:00']);
        Appointment::factory()->create(['fecha' => '2026-11-12', 'hora_inicio' => '10:00']);
        Appointment::factory()->cancelada()->create(['fecha' => '2026-11-13', 'hora_inicio' => '16:00']);
        Sanctum::actingAs($this->medico);

        $this->postJson('/api/schedule/blocks', [
            'fecha_inicio' => '2026-11-12',
            'fecha_fin' => '2026-11-13',
            'hora_inicio' => '15:00',
            'hora_fin' => '19:00',
            'motivo' => 'Congreso de ginecología',
        ])
            ->assertCreated()
            ->assertJsonPath('data.dia_completo', false)
            ->assertJsonPath('data.hora_inicio', '15:00')
            ->assertJsonCount(1, 'citas_afectadas')
            ->assertJsonPath('citas_afectadas.0.id', $affected->id)
            ->assertJsonPath('citas_afectadas.0.patient.id', $affected->patient_id);

        $this->assertDatabaseHas('schedule_blocks', ['motivo' => 'Congreso de ginecología']);
    });

    it('returns 422 for past dates, inverted ranges or a single hour', function () {
        Sanctum::actingAs($this->medico);

        $this->postJson('/api/schedule/blocks', [
            'fecha_inicio' => '2026-10-30',
            'fecha_fin' => '2026-10-29',
            'hora_inicio' => '15:00',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'fecha_inicio' => 'No se pueden crear bloqueos en fechas pasadas.',
                'fecha_fin' => 'La fecha de fin debe ser igual o posterior a la fecha de inicio.',
                'hora_fin' => 'El campo hora fin es obligatorio cuando hora inicio está presente.',
                'motivo' => 'El campo motivo es obligatorio.',
            ]);
    });

    it('returns 403 when the secretary creates a block', function () {
        Sanctum::actingAs(User::factory()->secretaria()->create());

        $this->postJson('/api/schedule/blocks', ['fecha_inicio' => '2026-12-25', 'fecha_fin' => '2026-12-25', 'motivo' => 'Navidad'])
            ->assertForbidden();

        $this->assertDatabaseCount('schedule_blocks', 0);
    });
});

describe('update', function () {
    it('turns a partial block into a full-day one and reports the newly affected appointments', function () {
        $block = ScheduleBlock::factory()->ausencia($this->medico)->parcial('15:00', '19:00')->create(['fecha_inicio' => '2026-11-12', 'fecha_fin' => '2026-11-12']);
        $morning = Appointment::factory()->create(['fecha' => '2026-11-12', 'hora_inicio' => '10:00']);
        Sanctum::actingAs($this->medico);

        $this->putJson("/api/schedule/blocks/{$block->id}", ['fecha_inicio' => '2026-11-12', 'fecha_fin' => '2026-11-12', 'motivo' => 'Enfermedad'])
            ->assertOk()
            ->assertJsonPath('data.dia_completo', true)
            ->assertJsonPath('citas_afectadas.0.id', $morning->id);
    });

    it('returns 403 when the secretary updates a block', function () {
        $block = ScheduleBlock::factory()->create(['fecha_inicio' => '2026-11-12', 'fecha_fin' => '2026-11-12', 'motivo' => 'Congreso']);
        Sanctum::actingAs(User::factory()->secretaria()->create());

        $this->putJson("/api/schedule/blocks/{$block->id}", ['fecha_inicio' => '2026-11-13', 'fecha_fin' => '2026-11-13', 'motivo' => 'Otro motivo'])
            ->assertForbidden();

        expect($block->fresh()->motivo)->toBe('Congreso');
    });
});

describe('citas_afectadas by role', function () {
    beforeEach(function () {
        $this->block = ScheduleBlock::factory()->create(['fecha_inicio' => '2026-11-20', 'fecha_fin' => '2026-11-20']);
        $this->patient = Patient::factory()->create([
            'cedula' => '1312345679',
            'nombres' => 'Paciente Confidencial',
            'telefono' => '0991112233',
            'email' => 'paciente@correo.test',
            'direccion' => 'Calle Privada 123',
        ]);
        $this->appointment = Appointment::factory()->for($this->patient)->create([
            'fecha' => '2026-11-20',
            'hora_inicio' => '10:00',
            'motivo' => 'Motivo reservado',
            'observaciones' => 'Observacion reservada',
        ]);
        $this->payload = ['fecha_inicio' => '2026-11-20', 'fecha_fin' => '2026-11-20', 'motivo' => 'Congreso'];
    });

    it('sends the administrator only the id, date and time', function (string $method, string $url) {
        Sanctum::actingAs(User::factory()->admin()->create());

        $response = $this->json($method, str_replace('{block}', $this->block->id, $url), $this->payload)->assertSuccessful();

        expect($response->json('citas_afectadas'))->toBe([
            ['id' => $this->appointment->id, 'fecha' => '2026-11-20', 'hora_inicio' => '10:00', 'hora_fin' => '10:30'],
        ]);

        foreach (['Motivo reservado', 'Observacion reservada', 'Paciente Confidencial', '1312345679', '0991112233', 'paciente@correo.test', 'Calle Privada 123'] as $privateValue) {
            expect($response->getContent())->not->toContain($privateValue);
        }
    })->with([
        'POST' => ['POST', '/api/schedule/blocks'],
        'PUT' => ['PUT', '/api/schedule/blocks/{block}'],
    ]);

    it('sends the physician the reason and the patient', function (string $method, string $url) {
        Sanctum::actingAs($this->medico);
        $absence = ScheduleBlock::factory()->ausencia($this->medico)->create(['fecha_inicio' => '2026-11-20', 'fecha_fin' => '2026-11-20']);

        $this->json($method, str_replace('{block}', $absence->id, $url), $this->payload)
            ->assertSuccessful()
            ->assertJsonPath('citas_afectadas.0.motivo', 'Motivo reservado')
            ->assertJsonPath('citas_afectadas.0.observaciones', 'Observacion reservada')
            ->assertJsonPath('citas_afectadas.0.patient.cedula', '1312345679')
            ->assertJsonPath('citas_afectadas.0.patient.telefono', '0991112233');
    })->with([
        'POST' => ['POST', '/api/schedule/blocks'],
        'PUT' => ['PUT', '/api/schedule/blocks/{block}'],
    ]);
});

describe('affected appointments of a saved block', function () {
    it('returns the pending appointments in order to the secretary, with no limit on how far ahead', function () {
        $block = ScheduleBlock::factory()->create(['fecha_inicio' => '2027-06-01', 'fecha_fin' => '2027-06-02']);
        $second = Appointment::factory()->create(['fecha' => '2027-06-02', 'hora_inicio' => '09:00']);
        $first = Appointment::factory()->create(['fecha' => '2027-06-01', 'hora_inicio' => '16:00', 'motivo' => 'Control']);
        Appointment::factory()->cancelada()->create(['fecha' => '2027-06-01', 'hora_inicio' => '10:00']);
        Appointment::factory()->create(['fecha' => '2027-06-03', 'hora_inicio' => '09:00']);
        Sanctum::actingAs(User::factory()->secretaria()->create());

        $response = $this->getJson("/api/schedule/blocks/{$block->id}/affected-appointments")
            ->assertOk()
            ->assertJsonPath('data.0.motivo', 'Control')
            ->assertJsonPath('data.0.patient.id', $first->patient_id);

        expect($response->json('data.*.id'))->toBe([$first->id, $second->id]);
    });

    it('leaves out past appointments of a block already in progress', function () {
        $block = ScheduleBlock::factory()->create(['fecha_inicio' => '2026-10-30', 'fecha_fin' => '2026-11-03']);
        Appointment::factory()->create(['fecha' => '2026-10-30', 'hora_inicio' => '10:00']);
        $upcoming = Appointment::factory()->create(['fecha' => '2026-11-03', 'hora_inicio' => '10:00']);
        Sanctum::actingAs($this->medico);

        $this->getJson("/api/schedule/blocks/{$block->id}/affected-appointments")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $upcoming->id);
    });

    it('applies the hours of a partial block', function () {
        $block = ScheduleBlock::factory()->parcial('15:00', '19:00')->create(['fecha_inicio' => '2026-11-12', 'fecha_fin' => '2026-11-12']);
        $afternoon = Appointment::factory()->create(['fecha' => '2026-11-12', 'hora_inicio' => '16:00']);
        Appointment::factory()->create(['fecha' => '2026-11-12', 'hora_inicio' => '10:00']);
        Sanctum::actingAs($this->medico);

        $this->getJson("/api/schedule/blocks/{$block->id}/affected-appointments")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $afternoon->id);
    });

    it('includes appointments of a deleted patient so they are not lost', function () {
        $block = ScheduleBlock::factory()->create(['fecha_inicio' => '2026-11-12', 'fecha_fin' => '2026-11-12']);
        $patient = Patient::factory()->create();
        Appointment::factory()->for($patient)->create(['fecha' => '2026-11-12', 'hora_inicio' => '10:00']);
        $patient->delete();
        Sanctum::actingAs(User::factory()->secretaria()->create());

        $response = $this->getJson("/api/schedule/blocks/{$block->id}/affected-appointments")->assertOk();

        expect($response->json('data.0.patient.deleted_at'))->not->toBeNull();
    });

    it('returns 403 to the administrator without revealing the appointments', function () {
        $block = ScheduleBlock::factory()->create(['fecha_inicio' => '2026-11-12', 'fecha_fin' => '2026-11-12']);
        Appointment::factory()->create(['fecha' => '2026-11-12', 'hora_inicio' => '10:00', 'motivo' => 'Motivo reservado']);
        Sanctum::actingAs(User::factory()->admin()->create());

        $response = $this->getJson("/api/schedule/blocks/{$block->id}/affected-appointments")->assertForbidden();

        expect($response->json('data'))->toBeNull()
            ->and($response->getContent())->not->toContain('Motivo reservado');
    });

    it('returns 401 without a token and 404 for an unknown block', function () {
        $block = ScheduleBlock::factory()->create();

        $this->getJson("/api/schedule/blocks/{$block->id}/affected-appointments")->assertUnauthorized();

        Sanctum::actingAs($this->medico);

        $this->getJson('/api/schedule/blocks/999999/affected-appointments')->assertNotFound();
    });
});

describe('destroy', function () {
    it('removes the block and reopens the day', function () {
        $block = ScheduleBlock::factory()->ausencia($this->medico)->create();
        Sanctum::actingAs($this->medico);

        $this->deleteJson("/api/schedule/blocks/{$block->id}")->assertNoContent();

        $this->assertModelMissing($block);
    });

    it('returns 403 when the secretary deletes a block', function () {
        $block = ScheduleBlock::factory()->create();
        Sanctum::actingAs(User::factory()->secretaria()->create());

        $this->deleteJson("/api/schedule/blocks/{$block->id}")->assertForbidden();

        $this->assertModelExists($block);
    });
});
