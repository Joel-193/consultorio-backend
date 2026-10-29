<?php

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

    it('returns 404 for a soft deleted patient', function () {
        $this->patient->delete();
        Sanctum::actingAs($this->medico);

        $this->getJson("/api/patients/{$this->patient->id}/history")->assertNotFound();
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
