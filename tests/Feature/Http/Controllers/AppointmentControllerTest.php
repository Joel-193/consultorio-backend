<?php

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\BusinessHour;
use App\Models\Consultation;
use App\Models\ConsultationType;
use App\Models\Patient;
use App\Models\ScheduleBlock;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-11-02 08:00'); // Monday
    seedBusinessHours();
    $this->secretaria = User::factory()->secretaria()->create();
    $this->patient = Patient::factory()->create();
});

it('returns 401 when no token is provided', function () {
    $this->getJson('/api/appointments')->assertUnauthorized();
});

it('returns 403 when an admin lists appointments', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->getJson('/api/appointments')->assertForbidden();
});

describe('index', function () {
    it('filters by date, status and patient', function () {
        $match = Appointment::factory()->for($this->patient)->create(['fecha' => '2026-11-03', 'hora_inicio' => '09:00']);
        Appointment::factory()->for($this->patient)->create(['fecha' => '2026-11-04', 'hora_inicio' => '09:00']);
        Appointment::factory()->for($this->patient)->cancelada()->create(['fecha' => '2026-11-03', 'hora_inicio' => '10:00']);
        Appointment::factory()->create(['fecha' => '2026-11-03', 'hora_inicio' => '11:00']);
        Sanctum::actingAs($this->secretaria);

        $this->getJson("/api/appointments?date=2026-11-03&status=programada&patient_id={$this->patient->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id)
            ->assertJsonPath('data.0.hora_inicio', '09:00')
            ->assertJsonPath('data.0.patient.id', $this->patient->id);
    });

    it('orders by date and time', function () {
        Appointment::factory()->create(['fecha' => '2026-11-04', 'hora_inicio' => '09:00']);
        Appointment::factory()->create(['fecha' => '2026-11-03', 'hora_inicio' => '15:00']);
        Appointment::factory()->create(['fecha' => '2026-11-03', 'hora_inicio' => '09:30']);
        Sanctum::actingAs(User::factory()->medico()->create());

        $response = $this->getJson('/api/appointments?from=2026-11-03&to=2026-11-04')->assertOk();

        expect($response->json('data.*.hora_inicio'))->toBe(['09:30', '15:00', '09:00']);
    });

    it('sorts by date descending, most recent first', function () {
        Appointment::factory()->create(['fecha' => '2026-11-03', 'hora_inicio' => '09:30']);
        Appointment::factory()->create(['fecha' => '2026-11-04', 'hora_inicio' => '09:00']);
        Appointment::factory()->create(['fecha' => '2026-11-03', 'hora_inicio' => '15:00']);
        Sanctum::actingAs($this->secretaria);

        $response = $this->getJson('/api/appointments?sort=-fecha')->assertOk();

        expect($response->json('data.*.fecha'))->toBe(['2026-11-04', '2026-11-03', '2026-11-03'])
            ->and($response->json('data.*.hora_inicio'))->toBe(['09:00', '15:00', '09:30']);
    });

    it('sorts by status in both directions with date and time as tiebreakers', function () {
        Appointment::factory()->create(['fecha' => '2026-11-04', 'hora_inicio' => '09:00']);
        Appointment::factory()->cancelada()->create(['fecha' => '2026-11-03', 'hora_inicio' => '10:00']);
        Appointment::factory()->create(['fecha' => '2026-11-03', 'hora_inicio' => '09:00']);
        Sanctum::actingAs($this->secretaria);

        $ascending = $this->getJson('/api/appointments?sort=estado')->assertOk();
        $descending = $this->getJson('/api/appointments?sort=-estado')->assertOk();

        expect($ascending->json('data.*.estado'))->toBe(['cancelada', 'programada', 'programada'])
            ->and($ascending->json('data.*.fecha'))->toBe(['2026-11-03', '2026-11-03', '2026-11-04'])
            ->and($descending->json('data.*.estado'))->toBe(['programada', 'programada', 'cancelada'])
            ->and($descending->json('data.*.fecha'))->toBe(['2026-11-03', '2026-11-04', '2026-11-03']);
    });

    it('paginates appointments of the same slot in a stable order', function () {
        $first = Appointment::factory()->cancelada()->create(['fecha' => '2026-11-03', 'hora_inicio' => '09:00']);
        $second = Appointment::factory()->cancelada()->create(['fecha' => '2026-11-03', 'hora_inicio' => '09:00']);
        Sanctum::actingAs($this->secretaria);

        $this->getJson('/api/appointments?sort=-fecha&per_page=1&page=1')->assertJsonPath('data.0.id', $second->id);
        $this->getJson('/api/appointments?sort=-fecha&per_page=1&page=2')->assertJsonPath('data.0.id', $first->id);
    });

    it('returns 422 when the sort value is not allowed', function (string $sort) {
        Sanctum::actingAs($this->secretaria);

        $this->getJson("/api/appointments?sort={$sort}")->assertUnprocessable()->assertJsonValidationErrors('sort');
    })->with(['hora', 'paciente', '--fecha', 'fecha;drop']);
});

describe('agenda', function () {
    it('returns the appointments, blocks and business hours of the range', function () {
        $appointment = Appointment::factory()->create(['fecha' => '2026-11-03', 'hora_inicio' => '09:00']);
        Appointment::factory()->cancelada()->create(['fecha' => '2026-11-03', 'hora_inicio' => '10:00']);
        Appointment::factory()->create(['fecha' => '2026-11-20', 'hora_inicio' => '09:00']);
        $block = ScheduleBlock::factory()->create(['fecha_inicio' => '2026-11-01', 'fecha_fin' => '2026-11-04', 'motivo' => 'Congreso']);
        ScheduleBlock::factory()->create(['fecha_inicio' => '2026-12-25', 'fecha_fin' => '2026-12-25']);
        Sanctum::actingAs($this->secretaria);

        $this->getJson('/api/appointments/agenda?from=2026-11-02&to=2026-11-08')
            ->assertOk()
            ->assertJsonPath('data.desde', '2026-11-02')
            ->assertJsonPath('data.duracion_cita', 30)
            ->assertJsonCount(11, 'data.horarios')
            ->assertJsonCount(1, 'data.citas')
            ->assertJsonPath('data.citas.0.id', $appointment->id)
            ->assertJsonCount(1, 'data.bloqueos')
            ->assertJsonPath('data.bloqueos.0.id', $block->id)
            ->assertJsonPath('data.bloqueos.0.motivo', 'Congreso');
    });

    it('returns 422 when the range is missing or longer than 62 days', function () {
        Sanctum::actingAs($this->secretaria);

        $this->getJson('/api/appointments/agenda')->assertUnprocessable()->assertJsonValidationErrors(['from', 'to']);

        $this->getJson('/api/appointments/agenda?from=2026-11-01&to=2027-01-15')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['to' => 'El rango de la agenda no puede superar 62 días.']);
    });
});

describe('store', function () {
    it('schedules an appointment registered by the current user', function () {
        Sanctum::actingAs($this->secretaria);

        $this->postJson('/api/appointments', [
            'patient_id' => $this->patient->id,
            'fecha' => '2026-11-03',
            'hora_inicio' => '09:30',
            'hora_fin' => '10:45',
            'motivo' => 'Control',
        ])
            ->assertCreated()
            ->assertJsonPath('data.fecha', '2026-11-03')
            ->assertJsonPath('data.hora_inicio', '09:30')
            ->assertJsonPath('data.hora_fin', '10:45')
            ->assertJsonPath('data.duracion_minutos', 75)
            ->assertJsonPath('data.consultation_type', null)
            ->assertJsonPath('data.estado', 'programada');

        $this->assertDatabaseHas('appointments', [
            'patient_id' => $this->patient->id,
            'registrado_por' => $this->secretaria->id,
            'estado' => 'programada',
        ]);
    });

    it('returns 422 with the reason when the slot is not bookable', function (array $payload, string $field, string $message) {
        ScheduleBlock::factory()->create(['fecha_inicio' => '2026-12-25', 'fecha_fin' => '2026-12-25', 'motivo' => 'Navidad']);
        Appointment::factory()->create(['fecha' => '2026-11-03', 'hora_inicio' => '10:00']);
        Sanctum::actingAs($this->secretaria);

        $this->postJson('/api/appointments', ['patient_id' => $this->patient->id, ...$payload])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$field => $message]);
    })->with([
        'holiday' => [['fecha' => '2026-12-25', 'hora_inicio' => '10:00', 'hora_fin' => '10:30'], 'fecha', 'El consultorio no atiende el 25/12/2026: Navidad'],
        'past' => [['fecha' => '2026-10-30', 'hora_inicio' => '10:00', 'hora_fin' => '10:30'], 'fecha', 'No se pueden agendar citas en fechas u horas pasadas.'],
        'sunday' => [['fecha' => '2026-11-08', 'hora_inicio' => '10:00', 'hora_fin' => '10:30'], 'fecha', 'El consultorio no atiende los domingos.'],
        'outside hours' => [['fecha' => '2026-11-07', 'hora_inicio' => '15:00', 'hora_fin' => '15:30'], 'hora_inicio', 'La cita de 15:00 a 15:30 queda fuera del horario de atención del sábado 07/11/2026: 09:00–13:00.'],
        'exceeds the shift' => [['fecha' => '2026-11-07', 'hora_inicio' => '12:30', 'hora_fin' => '13:15'], 'hora_inicio', 'La cita de 12:30 a 13:15 queda fuera del horario de atención del sábado 07/11/2026: 09:00–13:00.'],
        'taken' => [['fecha' => '2026-11-03', 'hora_inicio' => '10:00', 'hora_fin' => '10:30'], 'hora_inicio', 'Se cruza con otra cita del 03/11/2026 de 10:00 a 10:30.'],
        'ends inside another' => [['fecha' => '2026-11-03', 'hora_inicio' => '09:30', 'hora_fin' => '10:15'], 'hora_inicio', 'Se cruza con otra cita del 03/11/2026 de 10:00 a 10:30.'],
        'end before start' => [['fecha' => '2026-11-03', 'hora_inicio' => '11:00', 'hora_fin' => '10:45'], 'hora_fin', 'La hora de fin debe ser posterior a la hora de inicio.'],
        'off the grid' => [['fecha' => '2026-11-03', 'hora_inicio' => '11:10', 'hora_fin' => '11:40'], 'hora_inicio', 'Las horas van en pasos de 15 minutos (por ejemplo 09:00, 09:15, 09:30 o 09:45).'],
    ]);

    it('returns 422 when required fields are missing or the patient was deleted', function () {
        $this->patient->delete();
        Sanctum::actingAs($this->secretaria);

        $this->postJson('/api/appointments', ['patient_id' => $this->patient->id, 'hora_inicio' => '9am'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'patient_id' => 'El valor seleccionado en paciente no es válido.',
                'fecha' => 'El campo fecha es obligatorio.',
                'hora_inicio' => 'El campo hora inicio debe coincidir con el formato H:i.',
                'hora_fin' => 'El campo hora fin es obligatorio.',
            ]);
    });

    it('returns 422 instead of 500 when another booking takes the slot first', function () {
        Sanctum::actingAs($this->secretaria);
        $payload = ['patient_id' => $this->patient->id, 'fecha' => '2026-11-03', 'hora_inicio' => '09:00', 'hora_fin' => '09:30'];

        // Simulates a concurrent booking committed after this request was validated.
        Appointment::creating(function () {
            DB::table('appointments')->insertOrIgnore([
                'patient_id' => Patient::factory()->create()->id,
                'registrado_por' => $this->secretaria->id,
                'fecha' => '2026-11-03',
                'hora_inicio' => '09:00',
                'hora_fin' => '09:30',
                'estado' => 'programada',
            ]);
        });

        $this->postJson('/api/appointments', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['hora_inicio' => 'Ese horario acaba de ser ocupado por otra cita.']);
    });

    it('returns 422 when a concurrent booking overlaps only part of the range', function () {
        Sanctum::actingAs($this->secretaria);
        $payload = ['patient_id' => $this->patient->id, 'fecha' => '2026-11-03', 'hora_inicio' => '09:00', 'hora_fin' => '09:30'];

        // Another start (09:15), so only the exclusion constraint can stop it.
        Appointment::creating(function () {
            DB::table('appointments')->insert([
                'patient_id' => Patient::factory()->create()->id,
                'registrado_por' => $this->secretaria->id,
                'fecha' => '2026-11-03',
                'hora_inicio' => '09:15',
                'hora_fin' => '09:45',
                'estado' => 'programada',
            ]);
        });

        $this->postJson('/api/appointments', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['hora_inicio' => 'Ese horario acaba de ser ocupado por otra cita.']);
    });

    it('returns 403 when the physician schedules an appointment', function () {
        Sanctum::actingAs(User::factory()->medico()->create());

        $this->postJson('/api/appointments', ['patient_id' => $this->patient->id, 'fecha' => '2026-11-03', 'hora_inicio' => '09:00', 'hora_fin' => '09:30'])
            ->assertForbidden();
    });
});

describe('ranges and consultation types', function () {
    it('rejects an appointment that runs into a partial block', function () {
        ScheduleBlock::factory()->parcial('10:00', '11:00')->create(['fecha_inicio' => '2026-11-03', 'fecha_fin' => '2026-11-03', 'motivo' => 'Reunión']);
        Sanctum::actingAs($this->secretaria);

        $this->postJson('/api/appointments', ['patient_id' => $this->patient->id, 'fecha' => '2026-11-03', 'hora_inicio' => '09:30', 'hora_fin' => '10:15'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['fecha' => 'El consultorio no atiende el 03/11/2026 de 10:00 a 11:00: Reunión']);
    });

    it('lets an appointment be lengthened or moved over its own range', function () {
        $appointment = Appointment::factory()->create(['fecha' => '2026-11-03', 'hora_inicio' => '09:00', 'hora_fin' => '09:30']);
        Appointment::factory()->create(['fecha' => '2026-11-03', 'hora_inicio' => '10:30']);
        Sanctum::actingAs($this->secretaria);

        $this->putJson("/api/appointments/{$appointment->id}", ['hora_inicio' => '09:00', 'hora_fin' => '10:30'])
            ->assertOk()
            ->assertJsonPath('data.duracion_minutos', 90);

        $this->putJson("/api/appointments/{$appointment->id}", ['hora_inicio' => '09:15', 'hora_fin' => '10:45'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['hora_inicio' => 'Se cruza con otra cita del 03/11/2026 de 10:30 a 11:00.']);
    });

    it('stores the consultation type and only accepts active ones', function () {
        $type = ConsultationType::factory()->create(['nombre' => 'Control', 'duracion_minutos' => 45]);
        $inactive = ConsultationType::factory()->inactivo()->create();
        Sanctum::actingAs($this->secretaria);
        $payload = ['patient_id' => $this->patient->id, 'fecha' => '2026-11-03', 'hora_inicio' => '09:00', 'hora_fin' => '09:45'];

        $this->postJson('/api/appointments', [...$payload, 'consultation_type_id' => $inactive->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['consultation_type_id' => 'El tipo de consulta no existe o está desactivado.']);

        $this->postJson('/api/appointments', [...$payload, 'consultation_type_id' => $type->id])
            ->assertCreated()
            ->assertJsonPath('data.consultation_type', ['id' => $type->id, 'nombre' => 'Control']);
    });

    it('keeps a type deactivated after the appointment was booked', function () {
        $type = ConsultationType::factory()->create();
        $appointment = Appointment::factory()->create(['fecha' => '2026-11-03', 'consultation_type_id' => $type->id]);
        $type->update(['activo' => false]);
        Sanctum::actingAs($this->secretaria);

        $this->putJson("/api/appointments/{$appointment->id}", ['consultation_type_id' => $type->id, 'motivo' => 'Cambio'])->assertOk();
    });
});

describe('show', function () {
    it('returns the appointment with the patient and who scheduled it', function () {
        $appointment = Appointment::factory()->create(['registrado_por' => $this->secretaria->id]);
        Sanctum::actingAs(User::factory()->medico()->create());

        $this->getJson("/api/appointments/{$appointment->id}")
            ->assertOk()
            ->assertJsonPath('data.registrado_por.nombre', $this->secretaria->nombre)
            ->assertJsonPath('data.patient.id', $appointment->patient_id);
    });
});

describe('update', function () {
    it('reschedules to a free slot', function () {
        $appointment = Appointment::factory()->create(['fecha' => '2026-11-03', 'hora_inicio' => '09:00']);
        Sanctum::actingAs($this->secretaria);

        $this->patchJson("/api/appointments/{$appointment->id}", ['fecha' => '2026-11-05', 'hora_inicio' => '16:00', 'hora_fin' => '16:30'])
            ->assertOk()
            ->assertJsonPath('data.fecha', '2026-11-05')
            ->assertJsonPath('data.hora_inicio', '16:00');
    });

    it('allows changing only the time of the same day, including its own slot', function () {
        $appointment = Appointment::factory()->create(['fecha' => '2026-11-03', 'hora_inicio' => '09:00']);
        Sanctum::actingAs($this->secretaria);

        $this->patchJson("/api/appointments/{$appointment->id}", ['hora_inicio' => '09:00', 'hora_fin' => '09:30', 'motivo' => 'Ecografía'])->assertOk();
        $this->patchJson("/api/appointments/{$appointment->id}", ['hora_inicio' => '09:15', 'hora_fin' => '09:45'])->assertOk()->assertJsonPath('data.hora_inicio', '09:15');
    });

    it('returns 422 when rescheduling into a blocked day', function () {
        $appointment = Appointment::factory()->create(['fecha' => '2026-11-03', 'hora_inicio' => '09:00']);
        ScheduleBlock::factory()->create(['fecha_inicio' => '2026-11-10', 'fecha_fin' => '2026-11-10', 'motivo' => 'Congreso']);
        Sanctum::actingAs($this->secretaria);

        $this->patchJson("/api/appointments/{$appointment->id}", ['fecha' => '2026-11-10'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['fecha' => 'El consultorio no atiende el 10/11/2026: Congreso']);
    });

    it('returns 422 when the appointment is no longer scheduled', function () {
        $appointment = Appointment::factory()->cancelada()->create(['fecha' => '2026-11-03', 'hora_inicio' => '09:00']);
        Sanctum::actingAs($this->secretaria);

        $this->patchJson("/api/appointments/{$appointment->id}", ['hora_inicio' => '10:00', 'hora_fin' => '10:30'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['estado' => 'Solo se pueden modificar citas programadas.']);
    });
});

describe('updateStatus', function () {
    it('cancels a future appointment and frees its slot', function () {
        $appointment = Appointment::factory()->create(['fecha' => '2026-11-03', 'hora_inicio' => '09:00']);
        Sanctum::actingAs($this->secretaria);

        $this->patchJson("/api/appointments/{$appointment->id}/status", ['estado' => 'cancelada', 'observaciones' => 'La paciente llamó'])
            ->assertOk()
            ->assertJsonPath('data.estado', 'cancelada')
            ->assertJsonPath('data.observaciones', 'La paciente llamó');

        $this->postJson('/api/appointments', ['patient_id' => $this->patient->id, 'fecha' => '2026-11-03', 'hora_inicio' => '09:00', 'hora_fin' => '09:30'])->assertCreated();
    });

    it('lets the physician mark today\'s appointment as attended or no-show', function (string $estado) {
        $this->travelTo('2026-11-02 10:00'); // after the 09:00 start (B-16)
        $appointment = Appointment::factory()->create(['fecha' => '2026-11-02', 'hora_inicio' => '09:00']);
        Sanctum::actingAs(User::factory()->medico()->create());

        $this->patchJson("/api/appointments/{$appointment->id}/status", ['estado' => $estado])
            ->assertOk()
            ->assertJsonPath('data.estado', $estado);
    })->with(['atendida', 'no_asistio']);

    it('returns 422 for invalid transitions', function (string $setup, string $estado, string $message) {
        $appointment = $setup === 'cancelada'
            ? Appointment::factory()->cancelada()->create(['fecha' => '2026-11-03', 'hora_inicio' => '09:00'])
            : Appointment::factory()->create(['fecha' => '2026-11-03', 'hora_inicio' => '09:00']);
        Sanctum::actingAs($this->secretaria);

        $this->patchJson("/api/appointments/{$appointment->id}/status", ['estado' => $estado])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['estado' => $message]);
    })->with([
        'from cancelled' => ['cancelada', 'atendida', 'Solo se puede cambiar el estado de una cita programada.'],
        'attended in the future' => ['programada', 'atendida', 'No se puede marcar como atendida o no asistió una cita de una fecha futura.'],
        'back to scheduled' => ['programada', 'programada', 'El valor seleccionado en estado no es válido.'],
    ]);

    it('returns 403 when an admin changes the status', function () {
        $appointment = Appointment::factory()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->patchJson("/api/appointments/{$appointment->id}/status", ['estado' => 'cancelada'])->assertForbidden();

        expect($appointment->fresh()->estado)->toBe(AppointmentStatus::Programada);
    });
});

describe('consultation_id', function () {
    it('tells the physician which appointments already have a consultation', function (string $endpoint, string $path) {
        $this->travelTo('2026-11-03 12:00');
        $attended = Appointment::factory()->for($this->patient)->atendida()->create(['fecha' => '2026-11-03', 'hora_inicio' => '09:00']);
        $consultation = Consultation::factory()->for($this->patient)->create(['appointment_id' => $attended->id, 'fecha' => '2026-11-03']);
        Appointment::factory()->for($this->patient)->create(['fecha' => '2026-11-04', 'hora_inicio' => '09:00']);
        Sanctum::actingAs(User::factory()->medico()->create());

        $this->getJson($endpoint)
            ->assertOk()
            ->assertJsonPath("{$path}.0.consultation_id", $consultation->id)
            ->assertJsonPath("{$path}.1.consultation_id", null);
    })->with([
        'index' => ['/api/appointments', 'data'],
        'agenda' => ['/api/appointments/agenda?from=2026-11-02&to=2026-11-08', 'data.citas'],
    ]);

    it('includes the consultation id in the appointment detail and after a status change for the physician', function () {
        $appointment = Appointment::factory()->for($this->patient)->atendida()->create(['fecha' => '2026-11-02', 'hora_inicio' => '07:00']);
        $consultation = Consultation::factory()->for($this->patient)->create(['appointment_id' => $appointment->id, 'fecha' => '2026-11-02']);
        $today = Appointment::factory()->for($this->patient)->create(['fecha' => '2026-11-02', 'hora_inicio' => '09:00']);
        $this->travelTo('2026-11-02 10:00'); // after the 09:00 start (B-16)
        Sanctum::actingAs(User::factory()->medico()->create());

        $this->getJson("/api/appointments/{$appointment->id}")
            ->assertOk()
            ->assertJsonPath('data.consultation_id', $consultation->id);

        $this->patchJson("/api/appointments/{$today->id}/status", ['estado' => 'no_asistio'])
            ->assertOk()
            ->assertJsonPath('data.consultation_id', null);
    });

    it('ignores a consultation that was soft deleted', function () {
        $appointment = Appointment::factory()->for($this->patient)->atendida()->create(['fecha' => '2026-11-02', 'hora_inicio' => '07:00']);
        Consultation::factory()->for($this->patient)->create(['appointment_id' => $appointment->id])->delete();
        Sanctum::actingAs(User::factory()->medico()->create());

        $this->getJson("/api/appointments/{$appointment->id}")->assertOk()->assertJsonPath('data.consultation_id', null);
    });

    it('omits the field for the secretary in every appointment endpoint', function () {
        $appointment = Appointment::factory()->for($this->patient)->atendida()->create(['fecha' => '2026-11-02', 'hora_inicio' => '07:00']);
        Consultation::factory()->for($this->patient)->create(['appointment_id' => $appointment->id]);
        $future = Appointment::factory()->for($this->patient)->create(['fecha' => '2026-11-03', 'hora_inicio' => '09:00']);
        Sanctum::actingAs($this->secretaria);

        $this->getJson('/api/appointments')->assertOk()->assertJsonMissingPath('data.0.consultation_id');
        $this->getJson('/api/appointments/agenda?from=2026-11-02&to=2026-11-08')->assertOk()->assertJsonMissingPath('data.citas.0.consultation_id');
        $this->getJson("/api/appointments/{$appointment->id}")->assertOk()->assertJsonMissingPath('data.consultation_id');
        $this->patchJson("/api/appointments/{$future->id}/status", ['estado' => 'cancelada'])->assertOk()->assertJsonMissingPath('data.consultation_id');
    });

    it('loads the consultations with a fixed number of queries', function (string $endpoint) {
        Sanctum::actingAs(User::factory()->medico()->create());
        $countQueries = function () use ($endpoint): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->getJson($endpoint)->assertOk();

            return count(DB::getQueryLog());
        };

        $attended = Appointment::factory()->for($this->patient)->atendida()->create(['fecha' => '2026-11-02', 'hora_inicio' => '07:00']);
        Consultation::factory()->for($this->patient)->create(['appointment_id' => $attended->id]);
        $queriesWithOne = $countQueries();

        foreach (['09:00', '09:30', '10:00'] as $hora) {
            $appointment = Appointment::factory()->atendida()->create(['fecha' => '2026-11-02', 'hora_inicio' => $hora]);
            Consultation::factory()->for($appointment->patient)->create(['appointment_id' => $appointment->id]);
        }

        expect($countQueries())->toBe($queriesWithOne);
    })->with([
        'index' => '/api/appointments',
        'agenda' => '/api/appointments/agenda?from=2026-11-02&to=2026-11-08',
    ]);
});

it('does not expose a delete endpoint: appointments are cancelled', function () {
    $appointment = Appointment::factory()->create();
    Sanctum::actingAs($this->secretaria);

    $this->deleteJson("/api/appointments/{$appointment->id}")->assertMethodNotAllowed();
});

it('keeps business hours as the only source of the agenda', function () {
    BusinessHour::query()->delete();
    Sanctum::actingAs($this->secretaria);

    $this->postJson('/api/appointments', ['patient_id' => $this->patient->id, 'fecha' => '2026-11-03', 'hora_inicio' => '09:00', 'hora_fin' => '09:30'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['fecha' => 'El consultorio no atiende los martes.']);
});
