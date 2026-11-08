<?php

use App\Models\AuditLog;
use App\Models\Patient;
use App\Models\Pregnancy;
use App\Models\PrenatalControl;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-11-08 10:00');
    $this->medico = User::factory()->medico()->create();
    $this->patient = Patient::factory()->create();
});

it('returns 401 when no token is provided', function () {
    $this->getJson('/api/pregnancies')->assertUnauthorized();
});

it('returns 403 to the secretary and the administrator on every endpoint', function (string $role) {
    $pregnancy = Pregnancy::factory()->for($this->patient)->create();
    $control = PrenatalControl::factory()->for($pregnancy)->create(['fecha' => $pregnancy->fum->copy()->addWeeks(8)->toDateString()]);
    Sanctum::actingAs(User::factory()->{$role}()->create());

    $this->getJson('/api/pregnancies')->assertForbidden();
    $this->getJson("/api/pregnancies/{$pregnancy->id}")->assertForbidden();
    $this->postJson('/api/pregnancies', ['patient_id' => Patient::factory()->create()->id, 'fum' => '2026-09-01'])->assertForbidden();
    $this->putJson("/api/pregnancies/{$pregnancy->id}", ['riesgo' => 'alto'])->assertForbidden();
    $this->getJson("/api/pregnancies/{$pregnancy->id}/controls")->assertForbidden();
    $this->getJson("/api/pregnancies/{$pregnancy->id}/controls/{$control->id}")->assertForbidden();
    $this->postJson("/api/pregnancies/{$pregnancy->id}/controls", ['fecha' => '2026-11-08'])->assertForbidden();
    $this->putJson("/api/pregnancies/{$pregnancy->id}/controls/{$control->id}", ['peso' => 70])->assertForbidden();

    expect(Pregnancy::count())->toBe(1)->and(PrenatalControl::count())->toBe(1);
})->with(['secretaria', 'admin']);

it('does not expose a delete endpoint: pregnancies are corrected, not deleted', function () {
    $pregnancy = Pregnancy::factory()->create();
    Sanctum::actingAs($this->medico);

    $this->deleteJson("/api/pregnancies/{$pregnancy->id}")->assertMethodNotAllowed();
});

describe('index', function () {
    it('lists ongoing pregnancies first, then by most recent FUM, with the number of controls', function () {
        $finished = Pregnancy::factory()->for($this->patient)->finalizado()->create(['fum' => '2025-10-01']);
        $ongoing = Pregnancy::factory()->for($this->patient)->create(['fum' => '2026-05-01']);
        $otherOngoing = Pregnancy::factory()->create(['fum' => '2026-08-01']);
        PrenatalControl::factory()->for($ongoing)->create(['fecha' => '2026-07-01']);
        Sanctum::actingAs($this->medico);

        $response = $this->getJson('/api/pregnancies')->assertOk()->assertJsonPath('meta.total', 3);

        expect($response->json('data.*.id'))->toBe([$otherOngoing->id, $ongoing->id, $finished->id])
            ->and($response->json('data.1.controles_count'))->toBe(1)
            ->and($response->json('data.1'))->not->toHaveKey('controles');
    });

    it('filters by patient, status and risk', function () {
        $ongoing = Pregnancy::factory()->for($this->patient)->altoRiesgo()->create();
        $finished = Pregnancy::factory()->for($this->patient)->finalizado()->create();
        Pregnancy::factory()->create();
        Sanctum::actingAs($this->medico);

        expect($this->getJson("/api/pregnancies?patient_id={$this->patient->id}")->json('data.*.id'))->toBe([$ongoing->id, $finished->id])
            ->and($this->getJson("/api/pregnancies?patient_id={$this->patient->id}&estado=finalizado")->json('data.*.id'))->toBe([$finished->id])
            ->and($this->getJson('/api/pregnancies?riesgo=alto')->json('data.*.id'))->toBe([$ongoing->id]);
    });

    it('validates the filters', function () {
        Sanctum::actingAs($this->medico);

        $this->getJson('/api/pregnancies?estado=perdido&riesgo=medio&per_page=500')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['estado', 'riesgo', 'per_page']);
    });
});

describe('store', function () {
    it('registers an ongoing pregnancy and calculates its FPP and current weeks', function () {
        Sanctum::actingAs($this->medico);

        $this->postJson('/api/pregnancies', ['patient_id' => $this->patient->id, 'fum' => '2026-08-01', 'riesgo' => 'alto', 'observaciones' => 'Primigesta'])
            ->assertCreated()
            ->assertJsonPath('data.fum', '2026-08-01')
            ->assertJsonPath('data.fpp', '2027-05-08')
            ->assertJsonPath('data.semanas_actuales', 14)
            ->assertJsonPath('data.estado', 'en_curso')
            ->assertJsonPath('data.riesgo', 'alto')
            ->assertJsonPath('data.patient.id', $this->patient->id)
            ->assertJsonPath('data.controles_count', 0);
    });

    it('rejects a second ongoing pregnancy for the same patient', function () {
        Pregnancy::factory()->for($this->patient)->create();
        Sanctum::actingAs($this->medico);

        $this->postJson('/api/pregnancies', ['patient_id' => $this->patient->id, 'fum' => '2026-09-01'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['patient_id' => 'La paciente ya tiene un embarazo en curso.']);
    });

    it('allows registering a past finished pregnancy while another is ongoing', function () {
        Pregnancy::factory()->for($this->patient)->create();
        Sanctum::actingAs($this->medico);

        $this->postJson('/api/pregnancies', ['patient_id' => $this->patient->id, 'fum' => '2023-01-10', 'estado' => 'finalizado'])
            ->assertCreated()
            ->assertJsonPath('data.semanas_actuales', null);
    });

    it('keeps a single ongoing pregnancy in the database even if validation is bypassed', function () {
        Pregnancy::factory()->for($this->patient)->create();

        expect(fn () => Pregnancy::factory()->for($this->patient)->create())->toThrow(UniqueConstraintViolationException::class);
    });

    it('rejects an ongoing pregnancy whose FUM is too old', function () {
        Sanctum::actingAs($this->medico);

        $this->postJson('/api/pregnancies', ['patient_id' => $this->patient->id, 'fum' => '2025-12-01'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['fum' => 'Con esa FUM el embarazo tendría más de 45 semanas. Regístrelo como finalizado.']);
    });

    it('validates the fields in spanish', function () {
        $deleted = Patient::factory()->create();
        $deleted->delete();
        Sanctum::actingAs($this->medico);

        $this->postJson('/api/pregnancies', ['patient_id' => $deleted->id, 'fum' => '2026-12-01', 'riesgo' => 'medio'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['patient_id', 'fum', 'riesgo']);

        $this->postJson('/api/pregnancies', [])
            ->assertJsonValidationErrors(['patient_id', 'fum' => 'El campo FUM es obligatorio.']);
    });
});

describe('show', function () {
    it('shows the pregnancy with its controls in chronological order', function () {
        $pregnancy = Pregnancy::factory()->for($this->patient)->create(['fum' => '2026-05-01']);
        $late = PrenatalControl::factory()->for($pregnancy)->create(['fecha' => '2026-09-01', 'peso' => 64.5]);
        $early = PrenatalControl::factory()->for($pregnancy)->create(['fecha' => '2026-07-01']);
        Sanctum::actingAs($this->medico);

        $response = $this->getJson("/api/pregnancies/{$pregnancy->id}")
            ->assertOk()
            ->assertJsonPath('data.controles_count', 2)
            ->assertJsonPath('data.controles.1.peso', 64.5)
            ->assertJsonPath('data.controles.1.semanas_gestacion', 17);

        expect($response->json('data.controles.*.id'))->toBe([$early->id, $late->id]);
    });

    it('shows the pregnancy of a deleted patient', function () {
        $pregnancy = Pregnancy::factory()->for($this->patient)->create();
        $this->patient->delete();
        Sanctum::actingAs($this->medico);

        $this->getJson("/api/pregnancies/{$pregnancy->id}")
            ->assertOk()
            ->assertJsonPath('data.patient.id', $this->patient->id);
    });
});

describe('update', function () {
    it('corrects the FUM, recalculates the FPP and the weeks of the controls, and audits the change', function () {
        $pregnancy = Pregnancy::factory()->for($this->patient)->create(['fum' => '2026-05-01']);
        $control = PrenatalControl::factory()->for($pregnancy)->create(['fecha' => '2026-07-01']);
        Sanctum::actingAs($this->medico);

        $this->putJson("/api/pregnancies/{$pregnancy->id}", ['fum' => '2026-04-15'])
            ->assertOk()
            ->assertJsonPath('data.fpp', '2027-01-20')
            ->assertJsonPath('data.controles.0.semanas_gestacion', 11);

        $log = AuditLog::sole();

        expect($control->fresh()->semanas_gestacion)->toBe(11)
            ->and($log->auditable->is($pregnancy))->toBeTrue()
            ->and($log->user_id)->toBe($this->medico->id)
            ->and($log->valores_anteriores)->toBe(['fum' => '2026-05-01'])
            ->and($log->valores_nuevos)->toBe(['fum' => '2026-04-15']);
    });

    it('finishes a pregnancy and stops reporting the current weeks', function () {
        $pregnancy = Pregnancy::factory()->for($this->patient)->create();
        Sanctum::actingAs($this->medico);

        $this->putJson("/api/pregnancies/{$pregnancy->id}", ['estado' => 'finalizado'])
            ->assertOk()
            ->assertJsonPath('data.estado', 'finalizado')
            ->assertJsonPath('data.semanas_actuales', null);
    });

    it('does not reopen a pregnancy when the patient has another ongoing one', function () {
        $finished = Pregnancy::factory()->for($this->patient)->finalizado()->create(['fum' => '2026-03-01']);
        Pregnancy::factory()->for($this->patient)->create();
        Sanctum::actingAs($this->medico);

        $this->putJson("/api/pregnancies/{$finished->id}", ['estado' => 'en_curso'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['estado' => 'La paciente ya tiene un embarazo en curso.']);
    });

    it('rejects a FUM later than an existing control', function () {
        $pregnancy = Pregnancy::factory()->for($this->patient)->create(['fum' => '2026-05-01']);
        PrenatalControl::factory()->for($pregnancy)->create(['fecha' => '2026-07-01']);
        Sanctum::actingAs($this->medico);

        $this->putJson("/api/pregnancies/{$pregnancy->id}", ['fum' => '2026-07-15'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['fum' => 'La FUM no puede ser posterior a la fecha de un control prenatal ya registrado.']);

        expect(AuditLog::count())->toBe(0);
    });

    it('does not write an audit entry when nothing changes', function () {
        $pregnancy = Pregnancy::factory()->for($this->patient)->create(['riesgo' => 'bajo']);
        Sanctum::actingAs($this->medico);

        $this->putJson("/api/pregnancies/{$pregnancy->id}", ['riesgo' => 'bajo'])->assertOk();

        expect(AuditLog::count())->toBe(0);
    });
});
