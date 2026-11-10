<?php

use App\Models\Appointment;
use App\Models\MedicalHistory;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Laravel\Sanctum\Sanctum;

function validPatientPayload(array $overrides = []): array
{
    return [
        'cedula' => '1312345679',
        'nombres' => 'María José',
        'apellidos' => 'Pin Cedeño',
        'fecha_nacimiento' => '1995-03-14',
        'telefono' => '0991234567',
        'estado_civil' => 'casada',
        ...$overrides,
    ];
}

beforeEach(function () {
    $this->secretaria = User::factory()->secretaria()->create();
});

it('returns 401 when no token is provided', function () {
    $this->getJson('/api/patients')->assertUnauthorized();
});

it('returns 403 with a spanish message when an admin lists patients', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->getJson('/api/patients')
        ->assertForbidden()
        ->assertJsonPath('message', 'No tiene permiso para realizar esta acción.');
});

describe('index', function () {
    it('lists patients ordered by surname', function () {
        Patient::factory()->create(['apellidos' => 'Zambrano Vera']);
        Patient::factory()->create(['apellidos' => 'Alava Mero']);
        Sanctum::actingAs($this->secretaria);

        $this->getJson('/api/patients')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.apellidos', 'Alava Mero')
            ->assertJsonPath('meta.per_page', 15);
    });

    it('searches case-insensitively by any word of the name, cédula or clinical record number', function (string $search) {
        $match = Patient::factory()->create([
            'nombres' => 'María José',
            'apellidos' => 'Pin Cedeño',
            'cedula' => '1312345679',
            'numero_historia' => 'HC-000777',
        ]);
        Patient::factory()->create(['nombres' => 'Ana', 'apellidos' => 'Mero Vera', 'cedula' => '0912345675']);
        Sanctum::actingAs($this->secretaria);

        $this->getJson('/api/patients?search='.urlencode($search))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);
    })->with([
        'surname in lowercase' => 'pin',
        'first name and surname' => 'MARÍA cedeño',
        'partial cédula' => '131234',
        'clinical record number' => 'hc-000777',
    ]);

    it('ignores accents in the search, in both directions', function (string $search) {
        $accented = Patient::factory()->create(['nombres' => 'María', 'apellidos' => 'Pérez Vélez']);
        $plain = Patient::factory()->create(['nombres' => 'Maria', 'apellidos' => 'Perez Velez']);
        Patient::factory()->create(['nombres' => 'Ana', 'apellidos' => 'Mero Vera']);
        Sanctum::actingAs($this->secretaria);

        $ids = $this->getJson('/api/patients?search='.urlencode($search))->assertOk()->json('data.*.id');

        expect($ids)->toEqualCanonicalizing([$accented->id, $plain->id]);
    })->with([
        'without accents' => 'perez',
        'with accents' => 'Pérez',
        'two words mixed' => 'maría velez',
    ]);

    it('treats like wildcards in the search term as literal characters', function () {
        Patient::factory()->create();
        Sanctum::actingAs($this->secretaria);

        $this->getJson('/api/patients?search=%25')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    });

    it('does not list soft deleted patients', function () {
        Patient::factory()->create()->delete();
        Sanctum::actingAs($this->secretaria);

        $this->getJson('/api/patients')->assertOk()->assertJsonCount(0, 'data');
    });

    it('allows the physician to read the list', function () {
        Patient::factory()->create();
        Sanctum::actingAs(User::factory()->medico()->create());

        $this->getJson('/api/patients')->assertOk()->assertJsonCount(1, 'data');
    });

    it('sorts by the requested column, descending with a leading minus', function (string $sort, array $expectedCedulas) {
        Patient::factory()->create(['cedula' => '1312345679', 'apellidos' => 'Mero', 'fecha_nacimiento' => '1990-01-01', 'numero_historia' => 'HC-000002']);
        Patient::factory()->create(['cedula' => '0912345675', 'apellidos' => 'Zambrano', 'fecha_nacimiento' => '2000-01-01', 'numero_historia' => 'HC-000003']);
        Patient::factory()->create(['cedula' => '1712345675', 'apellidos' => 'Alava', 'fecha_nacimiento' => '1980-01-01', 'numero_historia' => 'HC-000001']);
        Sanctum::actingAs($this->secretaria);

        $response = $this->getJson('/api/patients?sort='.$sort)->assertOk();

        expect($response->json('data.*.cedula'))->toBe($expectedCedulas);
    })->with([
        'cédula ascending' => ['cedula', ['0912345675', '1312345679', '1712345675']],
        'cédula descending' => ['-cedula', ['1712345675', '1312345679', '0912345675']],
        'surname descending' => ['-apellidos', ['0912345675', '1312345679', '1712345675']],
        'birth date descending' => ['-fecha_nacimiento', ['0912345675', '1312345679', '1712345675']],
        'clinical record number ascending' => ['numero_historia', ['1712345675', '1312345679', '0912345675']],
    ]);

    it('rejects a sort column that is not allowed', function () {
        Sanctum::actingAs($this->secretaria);

        $this->getJson('/api/patients?sort=telefono')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sort');
    });

    it('filters by partial cédula, partial clinical record number and exact marital status', function (string $query) {
        $match = Patient::factory()->create(['cedula' => '1312345679', 'numero_historia' => 'HC-000777', 'estado_civil' => 'casada', 'apellidos' => 'Pin']);
        Patient::factory()->create(['cedula' => '0912345675', 'numero_historia' => 'HC-000001', 'estado_civil' => 'soltera', 'apellidos' => 'Pin']);
        Sanctum::actingAs($this->secretaria);

        $this->getJson('/api/patients?'.$query)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);
    })->with([
        'partial cédula' => 'cedula=13123',
        'partial clinical record number' => 'numero_historia=hc-0007',
        'marital status' => 'estado_civil=casada',
        'combined with search' => 'search=pin&estado_civil=casada',
    ]);

    it('rejects an invalid marital status filter', function () {
        Sanctum::actingAs($this->secretaria);

        $this->getJson('/api/patients?estado_civil=otra')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('estado_civil');
    });
});

describe('store', function () {
    it('registers a patient and assigns the next clinical record number', function () {
        Sanctum::actingAs($this->secretaria);

        $response = $this->postJson('/api/patients', validPatientPayload());

        $response->assertCreated()
            ->assertJsonPath('data.cedula', '1312345679')
            ->assertJsonPath('data.nombre_completo', 'María José Pin Cedeño')
            ->assertJsonPath('data.fecha_nacimiento', '1995-03-14')
            ->assertJsonPath('data.estado_civil', 'casada');

        $patient = Patient::find($response->json('data.id'));
        expect($patient->numero_historia)->toMatch('/^HC-\d{6}$/');
    });

    it('keeps a clinical record number typed in from the paper records', function () {
        Sanctum::actingAs($this->secretaria);

        $this->postJson('/api/patients', validPatientPayload(['numero_historia' => 'P-1024']))
            ->assertCreated()
            ->assertJsonPath('data.numero_historia', 'P-1024');
    });

    it('returns 422 with spanish messages when the required fields are missing', function () {
        Sanctum::actingAs($this->secretaria);

        $this->postJson('/api/patients')
            ->assertUnprocessable()
            ->assertJsonPath('message', 'El campo cédula es obligatorio. (y 3 errores más)')
            ->assertJsonValidationErrors([
                'cedula' => 'El campo cédula es obligatorio.',
                'nombres' => 'El campo nombres es obligatorio.',
                'apellidos' => 'El campo apellidos es obligatorio.',
                'fecha_nacimiento' => 'El campo fecha de nacimiento es obligatorio.',
            ]);
    });

    it('returns 422 for an invalid cédula', function () {
        Sanctum::actingAs($this->secretaria);

        $this->postJson('/api/patients', validPatientPayload(['cedula' => '1312345670']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cedula' => 'El campo cédula no es una cédula ecuatoriana válida.']);
    });

    it('returns 422 for a cédula already registered by an active patient', function () {
        Patient::factory()->create(['cedula' => '1312345679']);
        Sanctum::actingAs($this->secretaria);

        $this->postJson('/api/patients', validPatientPayload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cedula' => 'Ya existe un paciente registrado con esta cédula.'])
            ->assertJsonMissingPath('codigo')
            ->assertJsonMissingPath('patient_id');
    });

    it('returns 422 with a distinguishable code and the id to restore when the cédula belongs to a deleted patient', function () {
        $deleted = Patient::factory()->create(['cedula' => '1312345679']);
        $deleted->delete();
        Sanctum::actingAs($this->secretaria);

        $this->postJson('/api/patients', validPatientPayload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cedula' => 'Esta cédula pertenece a un paciente eliminado.'])
            ->assertJsonPath('codigo', 'paciente_eliminado')
            ->assertJsonPath('patient_id', $deleted->id);

        expect(Patient::withTrashed()->count())->toBe(1);
    });

    it('omits the id of the deleted patient when the user may not restore it', function () {
        Patient::factory()->create(['cedula' => '1312345679'])->delete();
        Gate::before(fn (User $user, string $ability) => $ability === 'restore' ? false : null);
        Sanctum::actingAs($this->secretaria);

        $this->postJson('/api/patients', validPatientPayload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cedula' => 'Esta cédula pertenece a un paciente eliminado.'])
            ->assertJsonPath('codigo', 'paciente_eliminado')
            ->assertJsonMissingPath('patient_id');
    });

    it('reports an invalid cédula before checking deleted patients', function () {
        Sanctum::actingAs($this->secretaria);

        $this->postJson('/api/patients', validPatientPayload(['cedula' => '1312345678x']))
            ->assertUnprocessable()
            ->assertJsonMissingPath('codigo');
    });

    it('returns 422 for a future birth date or an unknown marital status', function () {
        Sanctum::actingAs($this->secretaria);

        $this->postJson('/api/patients', validPatientPayload([
            'fecha_nacimiento' => now()->addDay()->toDateString(),
            'estado_civil' => 'comprometida',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'fecha_nacimiento' => 'La fecha de nacimiento no puede ser futura.',
                'estado_civil' => 'El valor seleccionado en estado civil no es válido.',
            ]);
    });

    it('returns 403 when the physician registers a patient', function () {
        Sanctum::actingAs(User::factory()->medico()->create());

        $this->postJson('/api/patients', validPatientPayload())->assertForbidden();

        $this->assertDatabaseMissing('patients', ['cedula' => '1312345679']);
    });
});

describe('show', function () {
    it('returns the basic data and age without clinical data', function () {
        $this->travelTo('2026-10-28');
        $patient = Patient::factory()->create(['fecha_nacimiento' => '1990-10-29']);
        MedicalHistory::factory()->for($patient)->create(['alergias' => 'Penicilina']);
        Sanctum::actingAs($this->secretaria);

        $this->getJson("/api/patients/{$patient->id}")
            ->assertOk()
            ->assertJsonPath('data.edad', 35)
            ->assertJsonMissingPath('data.alergias')
            ->assertJsonMissingPath('data.medical_history');
    });

    it('returns 404 for a soft deleted patient', function () {
        $patient = Patient::factory()->create();
        $patient->delete();
        Sanctum::actingAs($this->secretaria);

        $this->getJson("/api/patients/{$patient->id}")->assertNotFound();
    });

    it('returns a soft deleted patient to the physician with its deletion date', function () {
        $patient = Patient::factory()->create(['numero_historia' => 'HC-000123']);
        $patient->delete();
        Sanctum::actingAs(User::factory()->medico()->create());

        $this->getJson("/api/patients/{$patient->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $patient->id)
            ->assertJsonPath('data.numero_historia', 'HC-000123')
            ->assertJsonPath('data.deleted_at', fn (?string $deletedAt) => $deletedAt !== null);
    });

    it('returns an active patient to the physician with a null deletion date', function () {
        $patient = Patient::factory()->create();
        Sanctum::actingAs(User::factory()->medico()->create());

        $this->getJson("/api/patients/{$patient->id}")
            ->assertOk()
            ->assertJsonPath('data.deleted_at', null);
    });

    it('keeps returning 404 to the administrator for a soft deleted patient and 403 for an active one', function () {
        $active = Patient::factory()->create();
        $deleted = Patient::factory()->create();
        $deleted->delete();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson("/api/patients/{$deleted->id}")->assertNotFound();
        $this->getJson("/api/patients/{$active->id}")->assertForbidden();
    });

    it('returns 404 to the physician when the patient does not exist', function () {
        Sanctum::actingAs(User::factory()->medico()->create());

        $this->getJson('/api/patients/999999')->assertNotFound();
    });

    it('does not list soft deleted patients to the physician', function () {
        $active = Patient::factory()->create();
        Patient::factory()->create()->delete();
        Sanctum::actingAs(User::factory()->medico()->create());

        $this->getJson('/api/patients')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $active->id);
    });

    it('still returns 404 when editing or deleting a soft deleted patient', function () {
        $patient = Patient::factory()->create();
        $patient->delete();
        Sanctum::actingAs($this->secretaria);

        $this->putJson("/api/patients/{$patient->id}", ['nombres' => 'Ana'])->assertNotFound();
        $this->deleteJson("/api/patients/{$patient->id}")->assertNotFound();
    });
});

describe('checkCedula', function () {
    it('reports a cédula nobody holds as available', function () {
        Sanctum::actingAs($this->secretaria);

        $this->getJson('/api/patients/check-cedula?cedula=1312345679')
            ->assertOk()
            ->assertExactJson(['data' => ['estado' => 'disponible']]);
    });

    it('reports a cédula of an active patient without any personal data', function () {
        Patient::factory()->create(['cedula' => '1312345679']);
        Sanctum::actingAs($this->secretaria);

        $this->getJson('/api/patients/check-cedula?cedula=1312345679')
            ->assertOk()
            ->assertExactJson(['data' => ['estado' => 'activo']]);
    });

    it('reports a cédula of a deleted patient with only the id to restore it', function () {
        $patient = Patient::factory()->create(['cedula' => '1312345679']);
        $patient->delete();
        Sanctum::actingAs($this->secretaria);

        $this->getJson('/api/patients/check-cedula?cedula=1312345679')
            ->assertOk()
            ->assertExactJson(['data' => ['estado' => 'eliminado', 'patient_id' => $patient->id]]);
    });

    it('returns 422 with a spanish message for a missing or invalid cédula', function (string $query, string $message) {
        Sanctum::actingAs($this->secretaria);

        $this->getJson("/api/patients/check-cedula{$query}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cedula' => $message]);
    })->with([
        'missing' => ['', 'El campo cédula es obligatorio.'],
        'not ten digits' => ['?cedula=13123', 'El campo cédula debe tener 10 dígitos numéricos.'],
        'bad check digit' => ['?cedula=1312345678', 'cédula'],
    ]);

    it('returns 403 to the physician and the administrator', function (string $role) {
        Sanctum::actingAs(User::factory()->{$role}()->create());

        $this->getJson('/api/patients/check-cedula?cedula=1312345679')->assertForbidden();
    })->with(['medico', 'admin']);

    it('returns 401 when no token is provided', function () {
        $this->getJson('/api/patients/check-cedula?cedula=1312345679')->assertUnauthorized();
    });

    it('returns 429 after thirty checks in one minute', function () {
        Sanctum::actingAs($this->secretaria);

        foreach (range(1, 30) as $attempt) {
            $this->getJson('/api/patients/check-cedula?cedula=1312345679')->assertOk();
        }

        $this->getJson('/api/patients/check-cedula?cedula=1312345679')->assertTooManyRequests();
    });

    it('leaves the deleted-patient 422 of the registration unchanged', function () {
        $patient = Patient::factory()->create(['cedula' => '1312345679']);
        $patient->delete();
        Sanctum::actingAs($this->secretaria);

        $this->postJson('/api/patients', validPatientPayload())
            ->assertUnprocessable()
            ->assertJsonPath('codigo', 'paciente_eliminado')
            ->assertJsonPath('patient_id', $patient->id);
    });
});

describe('update', function () {
    it('updates only the given fields', function () {
        $patient = Patient::factory()->create(['nombres' => 'Ana', 'telefono' => '0990000000']);
        Sanctum::actingAs($this->secretaria);

        $this->patchJson("/api/patients/{$patient->id}", ['telefono' => '0987654321'])
            ->assertOk()
            ->assertJsonPath('data.telefono', '0987654321')
            ->assertJsonPath('data.nombres', 'Ana');
    });

    it('allows keeping the same cédula but not taking another patient\'s', function () {
        Patient::factory()->create(['cedula' => '0912345675']);
        $patient = Patient::factory()->create(['cedula' => '1312345679']);
        Sanctum::actingAs($this->secretaria);

        $this->patchJson("/api/patients/{$patient->id}", ['cedula' => '1312345679'])->assertOk();

        $this->patchJson("/api/patients/{$patient->id}", ['cedula' => '0912345675'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('cedula');
    });

    it('returns 403 when the physician edits a patient', function () {
        $patient = Patient::factory()->create(['nombres' => 'Ana']);
        Sanctum::actingAs(User::factory()->medico()->create());

        $this->patchJson("/api/patients/{$patient->id}", ['nombres' => 'Otra'])->assertForbidden();

        expect($patient->fresh()->nombres)->toBe('Ana');
    });
});

describe('destroy', function () {
    it('soft deletes the patient and keeps the medical history', function () {
        $patient = Patient::factory()->create();
        $history = MedicalHistory::factory()->for($patient)->create();
        Sanctum::actingAs($this->secretaria);

        $this->deleteJson("/api/patients/{$patient->id}")->assertNoContent();

        $this->assertSoftDeleted($patient);
        $this->assertNotSoftDeleted($history);
    });

    it('returns 409 with the pending appointments when the patient has scheduled appointments ahead', function () {
        $this->travelTo('2026-11-03 10:10');
        $patient = Patient::factory()->create();
        $inProgress = Appointment::factory()->for($patient)->create(['fecha' => '2026-11-03', 'hora_inicio' => '10:00']);
        $laterToday = Appointment::factory()->for($patient)->create(['fecha' => '2026-11-03', 'hora_inicio' => '16:00']);
        $tomorrow = Appointment::factory()->for($patient)->create(['fecha' => '2026-11-04', 'hora_inicio' => '09:00']);
        Sanctum::actingAs($this->secretaria);

        $response = $this->deleteJson("/api/patients/{$patient->id}")
            ->assertConflict()
            ->assertJsonPath('message', 'El paciente tiene citas programadas pendientes. Cancélelas antes de eliminarlo.');

        expect($response->json('citas_pendientes.*.id'))->toBe([$inProgress->id, $laterToday->id, $tomorrow->id]);
        $this->assertNotSoftDeleted($patient);
    });

    it('deletes the patient when the remaining appointments are finished, cancelled or already attended', function () {
        $this->travelTo('2026-11-03 10:10');
        $patient = Patient::factory()->create();
        Appointment::factory()->for($patient)->create(['fecha' => '2026-11-03', 'hora_inicio' => '09:30']);
        Appointment::factory()->for($patient)->create(['fecha' => '2026-11-02', 'hora_inicio' => '16:00']);
        Appointment::factory()->for($patient)->cancelada()->create(['fecha' => '2026-11-04', 'hora_inicio' => '09:00']);
        Appointment::factory()->for($patient)->atendida()->create(['fecha' => '2026-11-03', 'hora_inicio' => '10:00']);
        Sanctum::actingAs($this->secretaria);

        $this->deleteJson("/api/patients/{$patient->id}")->assertNoContent();

        $this->assertSoftDeleted($patient);
    });

    it('identifies a deleted patient in its past appointments', function () {
        $this->travelTo('2026-11-03 10:10');
        $patient = Patient::factory()->create();
        $appointment = Appointment::factory()->for($patient)->atendida()->create(['fecha' => '2026-11-02', 'hora_inicio' => '09:00']);
        Sanctum::actingAs($this->secretaria);

        $this->getJson("/api/appointments/{$appointment->id}")->assertJsonPath('data.patient.deleted_at', null);

        $this->deleteJson("/api/patients/{$patient->id}")->assertNoContent();

        $this->getJson("/api/appointments/{$appointment->id}")
            ->assertOk()
            ->assertJsonPath('data.patient.id', $patient->id)
            ->assertJsonPath('data.patient.deleted_at', fn (?string $deletedAt) => $deletedAt !== null);
        $this->getJson('/api/appointments')->assertJsonPath('data.0.patient.id', $patient->id);
    });

    it('returns 403 when the physician deletes a patient', function () {
        $patient = Patient::factory()->create();
        Sanctum::actingAs(User::factory()->medico()->create());

        $this->deleteJson("/api/patients/{$patient->id}")->assertForbidden();

        $this->assertNotSoftDeleted($patient);
    });
});

describe('restore', function () {
    it('restores a deleted patient with its clinical record and lists it again', function () {
        $patient = Patient::factory()->create(['numero_historia' => 'HC-000007']);
        $history = MedicalHistory::factory()->for($patient)->create();
        $patient->delete();
        Sanctum::actingAs($this->secretaria);

        $this->postJson("/api/patients/{$patient->id}/restore")
            ->assertOk()
            ->assertJsonPath('data.id', $patient->id)
            ->assertJsonPath('data.numero_historia', 'HC-000007');

        $this->assertNotSoftDeleted($patient);
        expect($patient->fresh()->medicalHistory->is($history))->toBeTrue();
        $this->getJson('/api/patients')->assertJsonPath('data.0.id', $patient->id);
    });

    it('leaves the patient\'s appointments as they were', function () {
        $this->travelTo('2026-11-02 08:00');
        $patient = Patient::factory()->create();
        $scheduled = Appointment::factory()->for($patient)->create(['fecha' => '2026-11-03', 'hora_inicio' => '09:00']);
        $cancelled = Appointment::factory()->for($patient)->cancelada()->create(['fecha' => '2026-11-04', 'hora_inicio' => '09:00']);
        $patient->delete();
        Sanctum::actingAs($this->secretaria);

        $this->postJson("/api/patients/{$patient->id}/restore")->assertOk();

        expect($scheduled->fresh()->estado->value)->toBe('programada')
            ->and($cancelled->fresh()->estado->value)->toBe('cancelada');
    });

    it('returns 409 when the patient is not deleted', function () {
        $patient = Patient::factory()->create();
        Sanctum::actingAs($this->secretaria);

        $this->postJson("/api/patients/{$patient->id}/restore")
            ->assertConflict()
            ->assertJsonPath('message', 'El paciente no está eliminado.');
    });

    it('returns 404 when the patient does not exist', function () {
        Sanctum::actingAs($this->secretaria);

        $this->postJson('/api/patients/999999/restore')->assertNotFound();
    });

    it('returns 403 to the physician and the administrator', function (string $role) {
        $patient = Patient::factory()->create();
        $patient->delete();
        Sanctum::actingAs(User::factory()->{$role}()->create());

        $this->postJson("/api/patients/{$patient->id}/restore")->assertForbidden();

        $this->assertSoftDeleted($patient);
    })->with(['medico', 'admin']);

    it('returns 401 when no token is provided', function () {
        $patient = Patient::factory()->create();
        $patient->delete();

        $this->postJson("/api/patients/{$patient->id}/restore")->assertUnauthorized();
    });
});
