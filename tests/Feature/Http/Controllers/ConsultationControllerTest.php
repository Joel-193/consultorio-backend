<?php

use App\Enums\AppointmentStatus;
use App\Enums\PregnancyStatus;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Consultation;
use App\Models\Patient;
use App\Models\Pregnancy;
use App\Models\PrenatalControl;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

function validConsultationPayload(array $overrides = []): array
{
    return [
        'motivo' => 'Flujo vaginal',
        'diagnostico' => 'Vaginitis',
        'cie10' => 'n76.0',
        'tratamiento' => 'Óvulos por 7 días',
        ...$overrides,
    ];
}

beforeEach(function () {
    $this->travelTo('2026-11-03 10:00');
    $this->medico = User::factory()->medico()->create();
    $this->patient = Patient::factory()->create();
});

it('returns 401 when no token is provided', function () {
    $this->getJson('/api/consultations')->assertUnauthorized();
});

it('returns 403 to the secretary and the administrator on every endpoint', function (string $role) {
    $consultation = Consultation::factory()->for($this->patient)->create(['medico_id' => $this->medico->id]);
    Sanctum::actingAs(User::factory()->{$role}()->create());

    $this->getJson('/api/consultations')->assertForbidden();
    $this->getJson("/api/patients/{$this->patient->id}/consultations")->assertForbidden();
    $this->getJson("/api/consultations/{$consultation->id}")->assertForbidden();
    $this->postJson('/api/consultations', validConsultationPayload(['patient_id' => $this->patient->id]))->assertForbidden();
    $this->putJson("/api/consultations/{$consultation->id}", ['diagnostico' => 'Otro'])->assertForbidden();

    expect(Consultation::count())->toBe(1);
})->with(['secretaria', 'admin']);

it('does not expose a delete endpoint: consultations are corrected, not deleted', function () {
    $consultation = Consultation::factory()->create(['medico_id' => $this->medico->id]);
    Sanctum::actingAs($this->medico);

    $this->deleteJson("/api/consultations/{$consultation->id}")->assertMethodNotAllowed();
});

describe('index', function () {
    it('lists the patient\'s consultations most recent first, with id as tiebreaker', function () {
        $older = Consultation::factory()->for($this->patient)->create(['fecha' => '2026-10-01']);
        $sameDayFirst = Consultation::factory()->for($this->patient)->create(['fecha' => '2026-11-02']);
        $sameDaySecond = Consultation::factory()->for($this->patient)->create(['fecha' => '2026-11-02']);
        Consultation::factory()->create(['fecha' => '2026-11-03']);
        Sanctum::actingAs($this->medico);

        $response = $this->getJson("/api/patients/{$this->patient->id}/consultations")
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0.patient.id', $this->patient->id);

        expect($response->json('data.*.id'))->toBe([$sameDaySecond->id, $sameDayFirst->id, $older->id]);
    });

    it('paginates in a stable order', function () {
        $first = Consultation::factory()->for($this->patient)->create(['fecha' => '2026-11-02']);
        $second = Consultation::factory()->for($this->patient)->create(['fecha' => '2026-11-02']);
        $third = Consultation::factory()->for($this->patient)->create(['fecha' => '2026-11-02']);
        Sanctum::actingAs($this->medico);

        $pages = collect([1, 2, 3])->map(fn (int $page) => $this->getJson("/api/consultations?per_page=1&page={$page}")
            ->assertJsonPath('meta.last_page', 3)
            ->json('data.0.id'));

        expect($pages->all())->toBe([$third->id, $second->id, $first->id]);
    });

    it('filters by patient and period', function () {
        $match = Consultation::factory()->for($this->patient)->create(['fecha' => '2026-10-15']);
        Consultation::factory()->for($this->patient)->create(['fecha' => '2026-09-15']);
        Consultation::factory()->create(['fecha' => '2026-10-15']);
        Sanctum::actingAs($this->medico);

        $this->getJson("/api/consultations?patient_id={$this->patient->id}&from=2026-10-01&to=2026-10-31")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);
    });

    it('lets the physician read the history of a deleted patient', function () {
        $consultation = Consultation::factory()->for($this->patient)->create(['fecha' => '2026-10-01']);
        $this->patient->delete();
        Sanctum::actingAs($this->medico);

        $this->getJson("/api/patients/{$this->patient->id}/consultations")
            ->assertOk()
            ->assertJsonPath('data.0.id', $consultation->id)
            ->assertJsonPath('data.0.patient.deleted_at', fn (?string $deletedAt) => $deletedAt !== null);
        $this->getJson("/api/consultations?patient_id={$this->patient->id}")->assertJsonPath('data.0.id', $consultation->id);
    });

    it('still hides the history of a deleted patient from the secretary', function () {
        $this->patient->delete();
        Sanctum::actingAs(User::factory()->secretaria()->create());

        $this->getJson("/api/patients/{$this->patient->id}/consultations")->assertForbidden();
    });

    it('returns 404 for the history of a patient that does not exist', function () {
        Sanctum::actingAs($this->medico);

        $this->getJson('/api/patients/999999/consultations')->assertNotFound();
    });
});

describe('store', function () {
    it('registers a consultation by the current physician, dated today, with the ICD-10 code in upper case', function () {
        Sanctum::actingAs($this->medico);

        $this->postJson('/api/consultations', validConsultationPayload(['patient_id' => $this->patient->id]))
            ->assertCreated()
            ->assertJsonPath('data.fecha', '2026-11-03')
            ->assertJsonPath('data.cie10', 'N76.0')
            ->assertJsonPath('data.appointment_id', null)
            ->assertJsonPath('data.medico.id', $this->medico->id)
            ->assertJsonPath('data.patient.numero_historia', $this->patient->numero_historia);

        $this->assertDatabaseHas('consultations', ['patient_id' => $this->patient->id, 'medico_id' => $this->medico->id, 'cie10' => 'N76.0']);
    });

    it('accepts ICD-10 codes with and without decimal part', function (string $code, string $stored) {
        Sanctum::actingAs($this->medico);

        $this->postJson('/api/consultations', validConsultationPayload(['patient_id' => $this->patient->id, 'cie10' => $code]))
            ->assertCreated()
            ->assertJsonPath('data.cie10', $stored);
    })->with([
        ['N76', 'N76'],
        ['n76.0', 'N76.0'],
        [' z34.00 ', 'Z34.00'],
        ['O09.51', 'O09.51'],
    ]);

    it('rejects malformed ICD-10 codes', function (string $code) {
        Sanctum::actingAs($this->medico);

        $this->postJson('/api/consultations', validConsultationPayload(['patient_id' => $this->patient->id, 'cie10' => $code]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cie10' => 'El código CIE-10 no tiene un formato válido (p. ej. N76 o N76.0).']);
    })->with(['N7', '76.0', 'N76.', 'N76.00000', 'N76-0']);

    it('returns 422 with spanish messages when required fields are missing', function () {
        Sanctum::actingAs($this->medico);

        $this->postJson('/api/consultations', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'patient_id',
                'motivo' => 'El campo motivo es obligatorio.',
                'diagnostico' => 'El campo diagnóstico es obligatorio.',
            ]);
    });

    it('rejects a future date and a deleted patient', function () {
        $deleted = Patient::factory()->create();
        $deleted->delete();
        Sanctum::actingAs($this->medico);

        $this->postJson('/api/consultations', validConsultationPayload(['patient_id' => $this->patient->id, 'fecha' => '2026-11-04']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['fecha' => 'La fecha de la consulta no puede ser futura.']);

        $this->postJson('/api/consultations', validConsultationPayload(['patient_id' => $deleted->id]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['patient_id' => 'El paciente no existe o fue eliminado.']);
    });

    it('links a scheduled appointment, marks it as attended and takes its date', function () {
        $appointment = Appointment::factory()->for($this->patient)->create(['fecha' => '2026-11-03', 'hora_inicio' => '09:30']);
        Sanctum::actingAs($this->medico);

        $this->postJson('/api/consultations', validConsultationPayload(['patient_id' => $this->patient->id, 'appointment_id' => $appointment->id]))
            ->assertCreated()
            ->assertJsonPath('data.appointment_id', $appointment->id)
            ->assertJsonPath('data.fecha', '2026-11-03');

        expect($appointment->fresh()->estado->value)->toBe('atendida');
    });

    it('links an appointment already marked as attended without changing it', function () {
        $appointment = Appointment::factory()->for($this->patient)->atendida()->create(['fecha' => '2026-11-02', 'hora_inicio' => '09:30']);
        Sanctum::actingAs($this->medico);

        $this->postJson('/api/consultations', validConsultationPayload([
            'patient_id' => $this->patient->id,
            'appointment_id' => $appointment->id,
            'fecha' => '2026-11-02',
        ]))
            ->assertCreated()
            ->assertJsonPath('data.fecha', '2026-11-02');

        expect($appointment->fresh()->estado->value)->toBe('atendida');
    });

    it('rejects invalid appointment links', function (string $setup, string $field, string $message) {
        $appointment = match ($setup) {
            'other patient' => Appointment::factory()->create(['fecha' => '2026-11-03', 'hora_inicio' => '09:00']),
            'cancelled' => Appointment::factory()->for($this->patient)->cancelada()->create(['fecha' => '2026-11-03', 'hora_inicio' => '09:00']),
            'no-show' => Appointment::factory()->for($this->patient)->noAsistio()->create(['fecha' => '2026-11-02', 'hora_inicio' => '09:00']),
            'future' => Appointment::factory()->for($this->patient)->create(['fecha' => '2026-11-04', 'hora_inicio' => '09:00']),
            'taken' => tap(Appointment::factory()->for($this->patient)->atendida()->create(['fecha' => '2026-11-02', 'hora_inicio' => '09:00']),
                fn (Appointment $appointment) => Consultation::factory()->for($this->patient)->create(['appointment_id' => $appointment->id])),
            'other date' => Appointment::factory()->for($this->patient)->create(['fecha' => '2026-11-03', 'hora_inicio' => '09:00']),
        };
        Sanctum::actingAs($this->medico);

        $this->postJson('/api/consultations', validConsultationPayload([
            'patient_id' => $this->patient->id,
            'appointment_id' => $appointment->id,
            ...($setup === 'other date' ? ['fecha' => '2026-11-02'] : []),
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$field => $message]);

        expect(Consultation::where('appointment_id', $appointment->id)->count())->toBe($setup === 'taken' ? 1 : 0);
    })->with([
        'other patient' => ['other patient', 'appointment_id', 'La cita no pertenece a este paciente.'],
        'cancelled' => ['cancelled', 'appointment_id', 'Solo se pueden vincular citas programadas o atendidas.'],
        'no-show' => ['no-show', 'appointment_id', 'Solo se pueden vincular citas programadas o atendidas.'],
        'future' => ['future', 'appointment_id', 'No se puede registrar la consulta de una cita futura.'],
        'taken' => ['taken', 'appointment_id', 'Esta cita ya tiene una consulta registrada.'],
        'other date' => ['other date', 'fecha', 'La fecha debe coincidir con la de la cita (03/11/2026).'],
    ]);

    it('returns 422 instead of 500 and rolls back the attended status when another request links the appointment first', function () {
        $appointment = Appointment::factory()->for($this->patient)->create(['fecha' => '2026-11-03', 'hora_inicio' => '09:00']);
        Sanctum::actingAs($this->medico);

        // Simulates a concurrent consultation committed after this request was validated.
        Consultation::creating(function () use ($appointment) {
            DB::table('consultations')->insertOrIgnore([
                'patient_id' => $this->patient->id,
                'appointment_id' => $appointment->id,
                'medico_id' => $this->medico->id,
                'fecha' => '2026-11-03',
                'motivo' => 'Concurrente',
                'diagnostico' => 'Concurrente',
            ]);
        });

        $this->postJson('/api/consultations', validConsultationPayload(['patient_id' => $this->patient->id, 'appointment_id' => $appointment->id]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['appointment_id' => 'Esta cita ya tiene una consulta registrada.']);

        expect($appointment->fresh()->estado->value)->toBe('programada')
            ->and(Consultation::count())->toBe(0);
    });
});

describe('show', function () {
    it('keeps showing the patient after it was deleted', function () {
        $consultation = Consultation::factory()->for($this->patient)->create(['medico_id' => $this->medico->id]);
        $this->patient->delete();
        Sanctum::actingAs($this->medico);

        $this->getJson("/api/consultations/{$consultation->id}")
            ->assertOk()
            ->assertJsonPath('data.patient.id', $this->patient->id)
            ->assertJsonPath('data.patient.deleted_at', fn (?string $deletedAt) => $deletedAt !== null)
            ->assertJsonPath('data.medico.nombre', $this->medico->nombre);
    });
});

describe('update', function () {
    it('lets the author correct the clinical fields and records the change in the audit log', function () {
        $consultation = Consultation::factory()->for($this->patient)->create([
            'medico_id' => $this->medico->id,
            'diagnostico' => 'Vaginitis',
            'cie10' => null,
            'tratamiento' => 'Óvulos',
        ]);
        Sanctum::actingAs($this->medico);
        $this->travelTo('2026-11-03 11:30');

        $this->putJson("/api/consultations/{$consultation->id}", ['diagnostico' => 'Vaginosis bacteriana', 'cie10' => 'n76.0', 'tratamiento' => 'Óvulos'])
            ->assertOk()
            ->assertJsonPath('data.diagnostico', 'Vaginosis bacteriana')
            ->assertJsonPath('data.cie10', 'N76.0');

        $log = AuditLog::sole();
        expect($log->user_id)->toBe($this->medico->id)
            ->and($log->accion)->toBe('actualizar')
            ->and($log->auditable->is($consultation))->toBeTrue()
            ->and($log->valores_anteriores)->toBe(['diagnostico' => 'Vaginitis', 'cie10' => null])
            ->and($log->valores_nuevos)->toBe(['diagnostico' => 'Vaginosis bacteriana', 'cie10' => 'N76.0'])
            ->and($log->created_at->toDateTimeString())->toBe('2026-11-03 11:30:00');
    });

    it('ignores the patient, appointment and date, and logs nothing when nothing changes', function () {
        $consultation = Consultation::factory()->for($this->patient)->create(['medico_id' => $this->medico->id, 'fecha' => '2026-11-01', 'motivo' => 'Control']);
        Sanctum::actingAs($this->medico);

        $this->putJson("/api/consultations/{$consultation->id}", [
            'motivo' => 'Control',
            'patient_id' => Patient::factory()->create()->id,
            'fecha' => '2026-10-01',
        ])->assertOk()->assertJsonPath('data.fecha', '2026-11-01');

        expect($consultation->fresh()->patient_id)->toBe($this->patient->id)
            ->and(AuditLog::count())->toBe(0);
    });

    it('lets the author correct a consultation of a deleted patient', function () {
        $consultation = Consultation::factory()->for($this->patient)->create(['medico_id' => $this->medico->id, 'diagnostico' => 'Original']);
        $this->patient->delete();
        Sanctum::actingAs($this->medico);

        $this->putJson("/api/consultations/{$consultation->id}", ['diagnostico' => 'Corregido'])
            ->assertOk()
            ->assertJsonPath('data.diagnostico', 'Corregido')
            ->assertJsonPath('data.patient.id', $this->patient->id);

        expect(AuditLog::sole()->valores_nuevos)->toBe(['diagnostico' => 'Corregido']);
    });

    it('returns 403 to a physician who is not the author', function () {
        $consultation = Consultation::factory()->for($this->patient)->create(['medico_id' => $this->medico->id, 'diagnostico' => 'Original']);
        Sanctum::actingAs(User::factory()->medico()->create());

        $this->putJson("/api/consultations/{$consultation->id}", ['diagnostico' => 'Cambiado'])->assertForbidden();

        expect($consultation->fresh()->diagnostico)->toBe('Original')
            ->and(AuditLog::count())->toBe(0);
    });

    it('returns 422 when a required field is emptied or the ICD-10 code is malformed', function () {
        $consultation = Consultation::factory()->for($this->patient)->create(['medico_id' => $this->medico->id]);
        Sanctum::actingAs($this->medico);

        $this->putJson("/api/consultations/{$consultation->id}", ['diagnostico' => '', 'cie10' => 'XX'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['diagnostico', 'cie10']);

        expect(AuditLog::count())->toBe(0);
    });

    it('does not save the change when the audit entry cannot be written', function () {
        $consultation = Consultation::factory()->for($this->patient)->create(['medico_id' => $this->medico->id, 'diagnostico' => 'Original']);
        Sanctum::actingAs($this->medico);
        AuditLog::creating(fn () => throw new RuntimeException('audit down'));

        $this->withoutExceptionHandling();

        expect(fn () => $this->putJson("/api/consultations/{$consultation->id}", ['diagnostico' => 'Cambiado']))
            ->toThrow(RuntimeException::class);

        expect($consultation->fresh()->diagnostico)->toBe('Original');
    });

    it('rolls back the audit entry when saving the consultation fails', function () {
        $consultation = Consultation::factory()->for($this->patient)->create(['medico_id' => $this->medico->id, 'diagnostico' => 'Original']);
        Sanctum::actingAs($this->medico);
        Consultation::updating(fn () => throw new RuntimeException('db down'));

        $this->withoutExceptionHandling();

        expect(fn () => $this->putJson("/api/consultations/{$consultation->id}", ['diagnostico' => 'Cambiado']))
            ->toThrow(RuntimeException::class);

        expect(AuditLog::count())->toBe(0)
            ->and($consultation->fresh()->diagnostico)->toBe('Original');
    });
});

describe('prenatal control', function () {
    beforeEach(function () {
        $this->travelTo('2026-11-08 10:00');
        $this->pregnancy = Pregnancy::factory()->for($this->patient)->create(['fum' => '2026-05-01']);
        Sanctum::actingAs($this->medico);
    });

    it('creates the consultation and its prenatal control together', function () {
        $response = $this->postJson('/api/consultations', validConsultationPayload([
            'patient_id' => $this->patient->id,
            'control_prenatal' => ['peso' => 68.5, 'presion_sistolica' => 110, 'presion_diastolica' => 70],
        ]))->assertCreated();

        $response
            ->assertJsonPath('data.control_prenatal.consultation_id', $response->json('data.id'))
            ->assertJsonPath('data.control_prenatal.pregnancy_id', $this->pregnancy->id)
            ->assertJsonPath('data.control_prenatal.fecha', '2026-11-08')
            ->assertJsonPath('data.control_prenatal.semanas_gestacion', 27)
            ->assertJsonPath('data.control_prenatal.peso', 68.5);
        expect(PrenatalControl::count())->toBe(1);
    });

    it('takes the appointment date for the control', function () {
        $appointment = Appointment::factory()->for($this->patient)->create(['fecha' => '2026-11-08', 'hora_inicio' => '09:00']);

        $this->postJson('/api/consultations', validConsultationPayload([
            'patient_id' => $this->patient->id,
            'appointment_id' => $appointment->id,
            'control_prenatal' => ['fcf' => 140],
        ]))
            ->assertCreated()
            ->assertJsonPath('data.control_prenatal.fecha', '2026-11-08')
            ->assertJsonPath('data.control_prenatal.fcf', 140);
    });

    it('rejects a control when the patient has no ongoing pregnancy', function () {
        $this->pregnancy->update(['estado' => PregnancyStatus::Finalizado]);

        $this->postJson('/api/consultations', validConsultationPayload([
            'patient_id' => $this->patient->id,
            'control_prenatal' => ['peso' => 60],
        ]))->assertUnprocessable()->assertJsonValidationErrors(['control_prenatal' => 'La paciente no tiene un embarazo en curso.']);

        expect(Consultation::count())->toBe(0);
    });

    it('rejects a diastolic pressure not lower than the systolic', function () {
        $this->postJson('/api/consultations', validConsultationPayload([
            'patient_id' => $this->patient->id,
            'control_prenatal' => ['presion_sistolica' => 90, 'presion_diastolica' => 90],
        ]))->assertUnprocessable()->assertJsonValidationErrors(['control_prenatal.presion_diastolica']);
    });

    it('validates the measurement ranges', function () {
        $this->postJson('/api/consultations', validConsultationPayload([
            'patient_id' => $this->patient->id,
            'control_prenatal' => ['peso' => 10, 'fcf' => 300],
        ]))->assertUnprocessable()->assertJsonValidationErrors(['control_prenatal.peso', 'control_prenatal.fcf']);
    });

    it('rolls back everything when the date is outside the pregnancy', function () {
        $this->postJson('/api/consultations', validConsultationPayload([
            'patient_id' => $this->patient->id,
            'fecha' => '2026-04-01',
            'control_prenatal' => ['peso' => 60],
        ]))->assertUnprocessable()->assertJsonValidationErrors(['control_prenatal']);

        expect(Consultation::count())->toBe(0)->and(PrenatalControl::count())->toBe(0);
    });

    it('keeps the appointment scheduled when the control is rejected', function () {
        $appointment = Appointment::factory()->for($this->patient)->create(['fecha' => '2026-11-08', 'hora_inicio' => '09:00']);
        $this->pregnancy->update(['estado' => PregnancyStatus::Finalizado]);

        $this->postJson('/api/consultations', validConsultationPayload([
            'patient_id' => $this->patient->id,
            'appointment_id' => $appointment->id,
            'control_prenatal' => ['peso' => 60],
        ]))->assertUnprocessable()->assertJsonValidationErrors(['control_prenatal']);

        expect($appointment->fresh()->estado)->toBe(AppointmentStatus::Programada)
            ->and(Consultation::count())->toBe(0);
    });

    it('rejects an empty control', function (array $control) {
        $this->postJson('/api/consultations', validConsultationPayload([
            'patient_id' => $this->patient->id,
            'control_prenatal' => $control,
        ]))->assertUnprocessable()->assertJsonValidationErrors(['control_prenatal' => 'Ingrese al menos un dato del control prenatal.']);

        expect(Consultation::count())->toBe(0);
    })->with([
        'empty object' => [[]],
        'all null' => [['peso' => null, 'fcf' => null, 'edema' => null]],
    ]);

    it('keeps working without control_prenatal', function () {
        $this->postJson('/api/consultations', validConsultationPayload(['patient_id' => $this->patient->id]))
            ->assertCreated()
            ->assertJsonPath('data.control_prenatal', null);

        expect(PrenatalControl::count())->toBe(0);
    });

    it('shows the linked control in the consultation detail', function () {
        $consultation = Consultation::factory()->for($this->patient)->create(['fecha' => '2026-11-02', 'medico_id' => $this->medico->id]);
        $control = PrenatalControl::factory()->for($this->pregnancy)->create(['consultation_id' => $consultation->id, 'fecha' => '2026-11-02']);

        $this->getJson("/api/consultations/{$consultation->id}")
            ->assertOk()
            ->assertJsonPath('data.control_prenatal.id', $control->id);
    });
});
