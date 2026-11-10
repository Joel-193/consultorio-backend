<?php

use App\Enums\AppointmentStatus;
use App\Enums\ScheduleBlockType;
use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\Notification;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\PrenatalControl;
use App\Models\ScheduleBlock;
use App\Models\User;
use App\Services\AgendaService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UserSeeder;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-11-04 08:00'); // Wednesday, before opening: today's appointments are still ahead.
    $this->seed(DatabaseSeeder::class);
    $this->agenda = app(AgendaService::class);
});

it('creates the staff accounts, and only the active ones can log in', function () {
    foreach ([UserSeeder::ADMIN, UserSeeder::MEDICO, UserSeeder::SECRETARIA] as $email) {
        $this->postJson('/api/login', ['email' => $email, 'password' => 'password'])->assertOk();
    }

    $this->postJson('/api/login', ['email' => 'anterior@consultorio.test', 'password' => 'password'])->assertUnprocessable();
});

it('creates 30 patients with a clinical history and one deleted patient', function () {
    expect(Patient::count())->toBe(30)
        ->and(Patient::onlyTrashed()->count())->toBe(1)
        ->and(Patient::doesntHave('medicalHistory')->count())->toBe(0);
});

it('seeds fundal heights consistent with the gestational age', function () {
    $controls = PrenatalControl::all();

    expect($controls)->not->toBeEmpty()
        ->and($controls->where('semanas_gestacion', '<', 12)->whereNotNull('altura_uterina'))->toBeEmpty()
        ->and($controls->where('semanas_gestacion', '>=', 12)->filter(
            fn (PrenatalControl $control) => abs($control->altura_uterina - $control->semanas_gestacion) > 2,
        ))->toBeEmpty();
});

it('books every scheduled appointment in a free range, except those an absence left to reschedule', function () {
    $scheduled = Appointment::where('estado', AppointmentStatus::Programada)->get();
    $toReschedule = $this->agenda->appointmentsToReschedule()->modelKeys();

    expect($scheduled->count())->toBeGreaterThanOrEqual(25)
        ->and($toReschedule)->not->toBeEmpty()
        ->and(Appointment::where('estado', AppointmentStatus::Programada)->whereDate('fecha', today())->count())->toBeGreaterThan(0);

    foreach ($scheduled as $appointment) {
        $reason = $this->agenda->rangeUnavailabilityReason($appointment->fecha, $appointment->startMinutes(), $appointment->endMinutes(), $appointment);

        expect($reason === null || in_array($appointment->id, $toReschedule, true))->toBeTrue("Cita {$appointment->id}: ".($reason['mensaje'] ?? ''))
            ->and($appointment->startMinutes() % 15)->toBe(0)
            ->and($appointment->endMinutes() % 15)->toBe(0);
    }
});

it('gives every attended appointment a consultation by the physician and a payment', function () {
    $medico = User::where('email', UserSeeder::MEDICO)->first();
    $attended = Appointment::where('estado', AppointmentStatus::Atendida)->get();

    expect($attended)->not->toBeEmpty()
        ->and($attended->every(fn (Appointment $a) => $a->fecha->lt(today())))->toBeTrue()
        ->and(Consultation::whereIn('appointment_id', $attended->modelKeys())->where('medico_id', $medico->id)->count())->toBe($attended->count())
        ->and(Payment::whereIn('consultation_id', Consultation::pluck('id'))->count())->toBe($attended->count());
});

it('registers closures as the admin, absences as the physician, and notifies the secretary', function () {
    $admin = User::where('email', UserSeeder::ADMIN)->first();
    $medico = User::where('email', UserSeeder::MEDICO)->first();
    $secretaria = User::where('email', UserSeeder::SECRETARIA)->first();

    expect(ScheduleBlock::where('tipo', ScheduleBlockType::CierreConsultorio)->get()->every(fn ($b) => $b->registrado_por === $admin->id && $b->isFullDay()))->toBeTrue()
        ->and(ScheduleBlock::where('tipo', ScheduleBlockType::AusenciaMedico)->get()->every(fn ($b) => $b->registrado_por === $medico->id))->toBeTrue()
        ->and(Notification::where('tipo', 'ausencia_creada')->count())->toBeGreaterThanOrEqual(1);

    Sanctum::actingAs($secretaria);
    $this->getJson('/api/notifications')->assertOk()->assertJsonPath('data.0.tipo', 'ausencia_creada');
});

it('serves the seeded data to each role through the API', function () {
    Sanctum::actingAs(User::where('email', UserSeeder::SECRETARIA)->first());
    $this->getJson('/api/appointments/agenda?from=2026-11-02&to=2026-11-08')->assertOk()->assertJsonPath('data.citas.0.consultation_type.id', fn ($id) => $id === null || is_int($id));
    $this->getJson('/api/appointments/to-reschedule')->assertOk()->assertJsonPath('data.0.estado', 'programada');
    $this->getJson('/api/schedule/available-slots?date=2026-11-05')->assertOk()->assertJsonPath('data.mensaje', null);
    $this->getJson('/api/patients?per_page=50')->assertOk()->assertJsonPath('meta.total', 30);
    $this->getJson('/api/schedule/blocks?tipo=ausencia_medico')->assertOk();

    Sanctum::actingAs(User::where('email', UserSeeder::MEDICO)->first());
    $patient = Consultation::first()->patient_id;
    $this->getJson("/api/patients/{$patient}/consultations")->assertOk()->assertJsonPath('meta.total', fn (int $total) => $total >= 1);
    $this->getJson("/api/patients/{$patient}/history")->assertOk();

    Sanctum::actingAs(User::where('email', UserSeeder::ADMIN)->first());
    $this->getJson('/api/consultation-types')->assertOk()->assertJsonCount(7, 'data');
    $this->getJson('/api/users')->assertOk()->assertJsonPath('meta.total', 4);
});
