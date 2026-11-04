<?php

use App\Models\AuditLog;
use App\Models\MedicalHistory;
use App\Models\Patient;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->medico = User::factory()->medico()->create();
    $this->patient = Patient::factory()->create();
});

it('returns 401 when no token is provided', function () {
    $this->getJson("/api/patients/{$this->patient->id}/history")->assertUnauthorized();
});

describe('show', function () {
    it('returns the history to the physician', function () {
        MedicalHistory::factory()->for($this->patient)->create(['alergias' => 'Penicilina', 'fum' => '2026-10-01']);
        Sanctum::actingAs($this->medico);

        $this->getJson("/api/patients/{$this->patient->id}/history")
            ->assertOk()
            ->assertJsonPath('data.patient_id', $this->patient->id)
            ->assertJsonPath('data.alergias', 'Penicilina')
            ->assertJsonPath('data.fum', '2026-10-01');
    });

    it('returns an empty history with zero pregnancies when none was recorded', function () {
        Sanctum::actingAs($this->medico);

        $this->getJson("/api/patients/{$this->patient->id}/history")
            ->assertOk()
            ->assertJsonPath('data.id', null)
            ->assertJsonPath('data.gestas', 0)
            ->assertJsonPath('data.alergias', null);

        expect($this->patient->medicalHistory()->exists())->toBeFalse();
    });

    it('returns 403 when the secretary reads the history', function () {
        MedicalHistory::factory()->for($this->patient)->create();
        Sanctum::actingAs(User::factory()->secretaria()->create());

        $this->getJson("/api/patients/{$this->patient->id}/history")
            ->assertForbidden()
            ->assertJsonMissingPath('data');
    });

    it('lets the physician read the history of a deleted patient', function () {
        MedicalHistory::factory()->for($this->patient)->create(['alergias' => 'Penicilina']);
        $this->patient->delete();
        Sanctum::actingAs($this->medico);

        $this->getJson("/api/patients/{$this->patient->id}/history")
            ->assertOk()
            ->assertJsonPath('data.patient_id', $this->patient->id)
            ->assertJsonPath('data.alergias', 'Penicilina');
    });

    it('returns 403 when the secretary reads the history of a deleted patient', function () {
        MedicalHistory::factory()->for($this->patient)->create();
        $this->patient->delete();
        Sanctum::actingAs(User::factory()->secretaria()->create());

        $this->getJson("/api/patients/{$this->patient->id}/history")
            ->assertForbidden()
            ->assertJsonMissingPath('data');
    });

    it('returns 404 for a patient that does not exist', function () {
        Sanctum::actingAs($this->medico);

        $this->getJson('/api/patients/999999/history')->assertNotFound();
    });
});

describe('update', function () {
    it('creates the history the first time it is saved', function () {
        Sanctum::actingAs($this->medico);

        $this->putJson("/api/patients/{$this->patient->id}/history", [
            'menarquia' => 12,
            'gestas' => 2,
            'partos' => 1,
            'cesareas' => 1,
            'alergias' => 'Ninguna conocida',
        ])
            ->assertCreated()
            ->assertJsonPath('data.gestas', 2)
            ->assertJsonPath('data.abortos', 0);

        $this->assertDatabaseHas('medical_histories', [
            'patient_id' => $this->patient->id,
            'menarquia' => 12,
            'alergias' => 'Ninguna conocida',
        ]);
    });

    it('updates the existing history without creating another one', function () {
        MedicalHistory::factory()->for($this->patient)->create(['gestas' => 1, 'partos' => 1, 'abortos' => 0, 'cesareas' => 0]);
        Sanctum::actingAs($this->medico);

        $this->putJson("/api/patients/{$this->patient->id}/history", ['metodo_anticonceptivo' => 'DIU'])
            ->assertOk()
            ->assertJsonPath('data.metodo_anticonceptivo', 'DIU')
            ->assertJsonPath('data.gestas', 1);

        expect(MedicalHistory::where('patient_id', $this->patient->id)->count())->toBe(1);
    });

    it('records who changed the history, when, and only the changed fields with their previous and new values', function () {
        $this->travelTo('2026-11-03 11:30');
        $history = MedicalHistory::factory()->for($this->patient)->create([
            'gestas' => 1, 'partos' => 1, 'abortos' => 0, 'cesareas' => 0,
            'fum' => '2026-10-01', 'alergias' => 'Ninguna', 'metodo_anticonceptivo' => null,
        ]);
        Sanctum::actingAs($this->medico);

        $this->putJson("/api/patients/{$this->patient->id}/history", [
            'fum' => '2026-10-20',
            'alergias' => 'Ninguna',
            'metodo_anticonceptivo' => 'DIU',
            'gestas' => 1,
        ])->assertOk();

        $log = AuditLog::sole();
        expect($log->user_id)->toBe($this->medico->id)
            ->and($log->accion)->toBe('actualizar')
            ->and($log->auditable->is($history))->toBeTrue()
            ->and($log->valores_anteriores)->toBe(['fum' => '2026-10-01', 'metodo_anticonceptivo' => null])
            ->and($log->valores_nuevos)->toBe(['fum' => '2026-10-20', 'metodo_anticonceptivo' => 'DIU'])
            ->and($log->created_at->toDateTimeString())->toBe('2026-11-03 11:30:00');
    });

    it('records the first save of the history as a creation without previous values', function () {
        Sanctum::actingAs($this->medico);

        $this->putJson("/api/patients/{$this->patient->id}/history", ['menarquia' => 12, 'alergias' => 'Penicilina'])->assertCreated();

        $log = AuditLog::sole();
        expect($log->accion)->toBe('crear')
            ->and($log->auditable->is($this->patient->medicalHistory))->toBeTrue()
            ->and($log->valores_anteriores)->toBeNull()
            ->and($log->valores_nuevos)->toMatchArray(['menarquia' => 12, 'alergias' => 'Penicilina', 'patient_id' => $this->patient->id]);
    });

    it('records nothing when the saved values are the same', function () {
        MedicalHistory::factory()->for($this->patient)->create(['fum' => '2026-10-01', 'alergias' => 'Ninguna']);
        Sanctum::actingAs($this->medico);

        $this->putJson("/api/patients/{$this->patient->id}/history", ['fum' => '2026-10-01', 'alergias' => 'Ninguna'])->assertOk();

        expect(AuditLog::count())->toBe(0);
    });

    it('does not save the change when the audit entry cannot be written', function () {
        MedicalHistory::factory()->for($this->patient)->create(['alergias' => 'Ninguna']);
        Sanctum::actingAs($this->medico);
        AuditLog::creating(fn () => throw new RuntimeException('audit down'));

        $this->withoutExceptionHandling();

        expect(fn () => $this->putJson("/api/patients/{$this->patient->id}/history", ['alergias' => 'Penicilina']))
            ->toThrow(RuntimeException::class);

        expect($this->patient->medicalHistory()->first()->alergias)->toBe('Ninguna');
    });

    it('returns 404 and changes nothing when editing the history of a deleted patient', function () {
        MedicalHistory::factory()->for($this->patient)->create(['alergias' => 'Ninguna']);
        $this->patient->delete();
        Sanctum::actingAs($this->medico);

        $this->putJson("/api/patients/{$this->patient->id}/history", ['alergias' => 'Penicilina'])->assertNotFound();

        expect($this->patient->medicalHistory()->first()->alergias)->toBe('Ninguna')
            ->and(AuditLog::count())->toBe(0);
    });

    it('records nothing when the request is rejected', function () {
        MedicalHistory::factory()->for($this->patient)->create();
        Sanctum::actingAs(User::factory()->secretaria()->create());

        $this->putJson("/api/patients/{$this->patient->id}/history", ['alergias' => 'Penicilina'])->assertForbidden();

        expect(AuditLog::count())->toBe(0);
    });

    it('returns 422 when gestas are fewer than the recorded outcomes', function () {
        MedicalHistory::factory()->for($this->patient)->create(['gestas' => 2, 'partos' => 2, 'abortos' => 0, 'cesareas' => 0]);
        Sanctum::actingAs($this->medico);

        $this->putJson("/api/patients/{$this->patient->id}/history", ['cesareas' => 1])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['gestas' => 'Las gestas no pueden ser menos que la suma de partos, abortos y cesáreas.']);
    });

    it('returns 422 for out of range or future values', function () {
        Sanctum::actingAs($this->medico);

        $this->putJson("/api/patients/{$this->patient->id}/history", [
            'menarquia' => 30,
            'fum' => now()->addWeek()->toDateString(),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'menarquia' => 'El campo menarquia debe estar entre 8 y 20.',
                'fum' => 'La FUM no puede ser una fecha futura.',
            ]);
    });

    it('returns 403 when the secretary edits the history, even with invalid data', function (array $payload) {
        Sanctum::actingAs(User::factory()->secretaria()->create());

        $this->putJson("/api/patients/{$this->patient->id}/history", $payload)->assertForbidden();

        expect($this->patient->medicalHistory()->exists())->toBeFalse();
    })->with([
        'valid data' => [['alergias' => 'Penicilina']],
        'invalid data' => [['menarquia' => 99]],
    ]);
});
