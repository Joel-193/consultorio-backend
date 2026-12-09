<?php

use App\Models\Patient;
use App\Models\Pregnancy;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-11-08 10:00');
    $this->medico = User::factory()->medico()->create();
    $this->patient = Patient::factory()->create();
    Sanctum::actingAs($this->medico);
});

it('rejects a FUM before 1900', function () {
    $this->postJson('/api/pregnancies', ['patient_id' => $this->patient->id, 'fum' => '1899-12-31'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('fum');
});

it('rejects a prenatal control or a consultation dated before 1900', function () {
    $pregnancy = Pregnancy::factory()->for($this->patient)->create(['fum' => '2026-05-01']);

    $this->postJson("/api/pregnancies/{$pregnancy->id}/controls", ['fecha' => '1899-06-01', 'peso' => 70])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('fecha');

    $this->postJson('/api/consultations', [
        'patient_id' => $this->patient->id,
        'motivo' => 'Control',
        'diagnostico' => 'Sano',
        'fecha' => '1899-06-01',
    ])->assertUnprocessable()->assertJsonValidationErrors('fecha');
});

it('refuses a prenatal control for a deleted patient', function () {
    $pregnancy = Pregnancy::factory()->for($this->patient)->create(['fum' => '2026-05-01']);
    $this->patient->delete();

    $this->postJson("/api/pregnancies/{$pregnancy->id}/controls", ['peso' => 70])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('control');
});

it('names the fields in Spanish in the validation messages', function () {
    $this->postJson('/api/consultations', ['motivo' => 'Control', 'diagnostico' => 'Sano'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.patient_id.0', 'El campo paciente es obligatorio.');
});
