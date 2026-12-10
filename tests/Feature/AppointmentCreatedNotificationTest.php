<?php

use App\Enums\NotificationType;
use App\Models\Appointment;
use App\Models\Notification;
use App\Models\Patient;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-11-02 08:00'); // Monday
    seedBusinessHours();
    $this->medico = User::factory()->medico()->create();
    $this->secretaria = User::factory()->secretaria()->create();
    $this->admin = User::factory()->admin()->create();
    $this->patient = Patient::factory()->create(['nombres' => 'Ana', 'apellidos' => 'Pérez']);
});

it('notifies only the active physician when the secretary books an appointment', function () {
    Sanctum::actingAs($this->secretaria);

    $this->postJson('/api/appointments', [
        'patient_id' => $this->patient->id,
        'fecha' => '2026-11-03',
        'hora_inicio' => '09:30',
        'hora_fin' => '10:00',
        'motivo' => 'Control',
    ])->assertCreated();

    $notification = Notification::sole();

    expect($notification->tipo)->toBe(NotificationType::CitaCreada)
        ->and($notification->titulo)->toBe('Cita nueva')
        ->and($notification->mensaje)->toBe('Cita nueva: Ana Pérez el 03/11/2026 a las 09:30.')
        ->and($notification->creado_por)->toBe($this->secretaria->id)
        ->and($notification->recipients()->pluck('user_id')->all())->toBe([$this->medico->id]);
});

it('lets the physician read the appointment notification', function () {
    Sanctum::actingAs($this->secretaria);
    $this->postJson('/api/appointments', [
        'patient_id' => $this->patient->id,
        'fecha' => '2026-11-03',
        'hora_inicio' => '09:30',
        'hora_fin' => '10:00',
    ])->assertCreated();

    Sanctum::actingAs($this->medico);

    $this->getJson('/api/notifications')
        ->assertOk()
        ->assertJsonPath('data.0.tipo', 'cita_creada')
        ->assertJsonPath('data.0.titulo', 'Cita nueva')
        ->assertJsonPath('data.0.citas.0.paciente', 'Ana Pérez')
        ->assertJsonPath('data.0.leida', false);
});

it('notifies the physician when the secretary reschedules an appointment', function () {
    $appointment = Appointment::factory()->for($this->patient)->create(['fecha' => '2026-11-03', 'hora_inicio' => '09:00', 'hora_fin' => '09:30']);
    Sanctum::actingAs($this->secretaria);

    $this->putJson("/api/appointments/{$appointment->id}", ['fecha' => '2026-11-04', 'hora_inicio' => '10:00', 'hora_fin' => '10:30'])
        ->assertOk();

    expect(Notification::sole()->mensaje)->toBe('Cita reprogramada: Ana Pérez el 04/11/2026 a las 10:00.');
});

it('does not notify when the secretary only edits the notes', function () {
    $appointment = Appointment::factory()->for($this->patient)->create(['fecha' => '2026-11-03', 'hora_inicio' => '09:00', 'hora_fin' => '09:30']);
    Sanctum::actingAs($this->secretaria);

    $this->putJson("/api/appointments/{$appointment->id}", ['motivo' => 'Cambio de motivo'])->assertOk();

    expect(Notification::count())->toBe(0);
});

it('does not notify when there is no active physician', function () {
    $this->medico->update(['activo' => false]);
    Sanctum::actingAs($this->secretaria);

    $this->postJson('/api/appointments', [
        'patient_id' => $this->patient->id,
        'fecha' => '2026-11-03',
        'hora_inicio' => '09:30',
        'hora_fin' => '10:00',
    ])->assertCreated();

    expect(Notification::count())->toBe(0);
});
