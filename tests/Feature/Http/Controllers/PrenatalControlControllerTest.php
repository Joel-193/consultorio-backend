<?php

use App\Models\AuditLog;
use App\Models\Consultation;
use App\Models\Patient;
use App\Models\Pregnancy;
use App\Models\PrenatalControl;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-11-08 10:00');
    $this->medico = User::factory()->medico()->create();
    $this->patient = Patient::factory()->create();
    $this->pregnancy = Pregnancy::factory()->for($this->patient)->create(['fum' => '2026-05-01']);
    Sanctum::actingAs($this->medico);
});

function controlsUrl(Pregnancy $pregnancy, ?PrenatalControl $control = null): string
{
    return "/api/pregnancies/{$pregnancy->id}/controls".($control ? "/{$control->id}" : '');
}

describe('index and show', function () {
    it('lists the controls of the pregnancy in chronological order', function () {
        $late = PrenatalControl::factory()->for($this->pregnancy)->create(['fecha' => '2026-09-01']);
        $early = PrenatalControl::factory()->for($this->pregnancy)->create(['fecha' => '2026-07-01']);
        PrenatalControl::factory()->create();

        expect($this->getJson(controlsUrl($this->pregnancy))->assertOk()->json('data.*.id'))->toBe([$early->id, $late->id]);
    });

    it('answers 404 for a control of another pregnancy', function () {
        $other = PrenatalControl::factory()->create();

        $this->getJson(controlsUrl($this->pregnancy, $other))->assertNotFound();
        $this->putJson(controlsUrl($this->pregnancy, $other), ['peso' => 70])->assertNotFound();
    });
});

describe('store', function () {
    it('registers a control and calculates the gestational age', function () {
        $this->postJson(controlsUrl($this->pregnancy), [
            'fecha' => '2026-11-06',
            'peso' => 68.25,
            'presion_sistolica' => 110,
            'presion_diastolica' => 70,
            'altura_uterina' => 26.5,
            'fcf' => 140,
            'movimientos_fetales' => true,
            'edema' => false,
            'observaciones' => 'Sin novedades',
        ])
            ->assertCreated()
            ->assertJsonPath('data.pregnancy_id', $this->pregnancy->id)
            ->assertJsonPath('data.fecha', '2026-11-06')
            ->assertJsonPath('data.semanas_gestacion', 27)
            ->assertJsonPath('data.peso', 68.25)
            ->assertJsonPath('data.altura_uterina', 26.5)
            ->assertJsonPath('data.movimientos_fetales', true);
    });

    it('uses today when no date is given', function () {
        $this->postJson(controlsUrl($this->pregnancy), ['peso' => 70])
            ->assertCreated()
            ->assertJsonPath('data.fecha', '2026-11-08');
    });

    it('links a consultation of the patient and takes its date', function () {
        $consultation = Consultation::factory()->for($this->patient)->create(['fecha' => '2026-11-02', 'medico_id' => $this->medico->id]);

        $this->postJson(controlsUrl($this->pregnancy), ['consultation_id' => $consultation->id, 'peso' => 70])
            ->assertCreated()
            ->assertJsonPath('data.consultation_id', $consultation->id)
            ->assertJsonPath('data.fecha', '2026-11-02');
    });

    it('rejects a consultation of another patient, already linked, or on another date', function () {
        $foreign = Consultation::factory()->create(['fecha' => '2026-11-02']);
        $linked = Consultation::factory()->for($this->patient)->create(['fecha' => '2026-11-02']);
        PrenatalControl::factory()->for($this->pregnancy)->create(['consultation_id' => $linked->id, 'fecha' => '2026-11-02']);
        $own = Consultation::factory()->for($this->patient)->create(['fecha' => '2026-11-03']);

        $this->postJson(controlsUrl($this->pregnancy), ['consultation_id' => $foreign->id])
            ->assertJsonValidationErrors(['consultation_id' => 'La consulta no pertenece a esta paciente.']);
        $this->postJson(controlsUrl($this->pregnancy), ['consultation_id' => $linked->id])
            ->assertJsonValidationErrors(['consultation_id' => 'Esta consulta ya tiene un control prenatal registrado.']);
        $this->postJson(controlsUrl($this->pregnancy), ['consultation_id' => $own->id, 'fecha' => '2026-11-04'])
            ->assertJsonValidationErrors(['fecha' => 'La fecha debe coincidir con la de la consulta (03/11/2026).']);
    });

    it('rejects a date before the FUM, in the future or beyond 45 weeks', function () {
        $this->postJson(controlsUrl($this->pregnancy), ['fecha' => '2026-04-30'])
            ->assertJsonValidationErrors(['fecha' => 'La fecha del control no puede ser anterior a la FUM (01/05/2026).']);
        $this->postJson(controlsUrl($this->pregnancy), ['fecha' => '2026-11-09'])
            ->assertJsonValidationErrors(['fecha']);

        $old = Pregnancy::factory()->create(['fum' => '2025-01-01']);
        $this->postJson(controlsUrl($old), ['fecha' => '2025-11-20', 'peso' => 70])
            ->assertJsonValidationErrors(['fecha' => 'En esa fecha el embarazo tendría más de 45 semanas.']);
    });

    it('rejects new controls for a closed pregnancy', function () {
        $closed = Pregnancy::factory()->for(Patient::factory())->finalizado()->create();

        $this->postJson(controlsUrl($closed), ['fecha' => $closed->fecha_cierre->toDateString(), 'peso' => 70])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['control' => 'El embarazo está cerrado: no admite nuevos controles.']);

        expect($closed->prenatalControls()->count())->toBe(0);
    });

    it('rejects a control without any measurement or observation', function () {
        $this->postJson(controlsUrl($this->pregnancy), ['fecha' => '2026-11-06', 'peso' => null, 'observaciones' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['control' => 'Ingrese al menos un dato del control prenatal.']);

        expect($this->pregnancy->prenatalControls()->count())->toBe(0);
    });

    it('validates the ranges of the measurements', function () {
        $this->postJson(controlsUrl($this->pregnancy), [
            'peso' => 5, 'presion_sistolica' => 300, 'altura_uterina' => 80, 'fcf' => 20, 'edema' => 'quizas',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['peso', 'presion_sistolica', 'presion_diastolica', 'altura_uterina', 'fcf', 'edema']);
    });

    it('requires the diastolic pressure to be lower than the systolic one', function () {
        $this->postJson(controlsUrl($this->pregnancy), ['presion_sistolica' => 90, 'presion_diastolica' => 90])
            ->assertJsonValidationErrors(['presion_diastolica' => 'La presión diastólica debe ser menor que la sistólica.']);
    });
});

describe('update', function () {
    it('corrects the measurements and the date, recalculating the weeks and auditing the change', function () {
        $control = PrenatalControl::factory()->for($this->pregnancy)->create(['fecha' => '2026-07-01', 'peso' => 60]);

        $this->putJson(controlsUrl($this->pregnancy, $control), ['fecha' => '2026-07-15', 'peso' => 61.5])
            ->assertOk()
            ->assertJsonPath('data.semanas_gestacion', 10)
            ->assertJsonPath('data.peso', 61.5);

        $log = AuditLog::sole();

        expect($log->auditable->is($control))->toBeTrue()
            ->and($log->valores_anteriores)->toMatchArray(['fecha' => '2026-07-01', 'peso' => '60.00'])
            ->and($log->valores_nuevos)->toMatchArray(['fecha' => '2026-07-15', 'peso' => '61.50']);
    });

    it('checks the pressure against the stored value', function () {
        $control = PrenatalControl::factory()->for($this->pregnancy)->create(['fecha' => '2026-07-01', 'presion_sistolica' => 100, 'presion_diastolica' => 60]);

        $this->putJson(controlsUrl($this->pregnancy, $control), ['presion_sistolica' => 100, 'presion_diastolica' => 110])
            ->assertJsonValidationErrors(['presion_diastolica']);
    });

    it('does not change the date of a control linked to a consultation', function () {
        $consultation = Consultation::factory()->for($this->patient)->create(['fecha' => '2026-11-02']);
        $control = PrenatalControl::factory()->for($this->pregnancy)->create(['consultation_id' => $consultation->id, 'fecha' => '2026-11-02']);

        $this->putJson(controlsUrl($this->pregnancy, $control), ['fecha' => '2026-11-01'])
            ->assertJsonValidationErrors(['fecha' => 'La fecha de un control vinculado a una consulta no se puede cambiar.']);
        $this->putJson(controlsUrl($this->pregnancy, $control), ['fecha' => '2026-11-02', 'fcf' => 150])->assertOk();
    });
});
