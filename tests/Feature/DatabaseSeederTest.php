<?php

use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Enums\PregnancyStatus;
use App\Enums\ScheduleBlockType;
use App\Models\Appointment;
use App\Models\BusinessHour;
use App\Models\CashClosing;
use App\Models\Consultation;
use App\Models\Notification;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Pregnancy;
use App\Models\PrenatalControl;
use App\Models\ScheduleBlock;
use App\Models\User;
use App\Services\AgendaService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PaymentSeeder;
use Database\Seeders\PregnancyScenarioSeeder;
use Database\Seeders\UserSeeder;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-11-04 11:00'); // Wednesday mid-morning: some of today's appointments started, others are ahead.
    $this->seed(DatabaseSeeder::class);
    $this->agenda = app(AgendaService::class);
});

it('creates the staff accounts, and only the active ones can log in', function () {
    $credentials = [
        UserSeeder::ADMIN => '$admin-193',
        UserSeeder::MEDICO => '$medico-193',
        UserSeeder::SECRETARIA => '$secretaria-193',
    ];

    foreach ($credentials as $email => $password) {
        $this->postJson('/api/login', ['email' => $email, 'password' => $password])->assertOk();
    }

    $this->postJson('/api/login', ['email' => 'anterior@consultorio.com', 'password' => '$secretaria-193'])->assertUnprocessable();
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

it('seeds the pregnancy scenarios with their notifications for the physician', function () {
    $scenarios = Pregnancy::where('observaciones', 'like', PregnancyScenarioSeeder::MARCA.'%')->get();
    $medico = User::where('email', UserSeeder::MEDICO)->sole();
    $notifications = Notification::receivedBy($medico)->where('tipo', 'embarazo_sin_cierre')->get();

    expect($scenarios)->toHaveCount(6)
        ->and($scenarios->where('estado', PregnancyStatus::EnCurso)->filter->isProbablyAbandoned())->toHaveCount(1)
        ->and($scenarios->pluck('motivo_cierre')->filter()->map->value->sort()->values()->all())->toBe(['abandono', 'aborto_espontaneo', 'parto'])
        ->and($notifications)->toHaveCount(2)
        ->and($notifications->whereNull('leida_en'))->toHaveCount(1);

    // Re-running the seeder does not duplicate anything, and the daily check has nothing left to notify.
    $this->seed(PregnancyScenarioSeeder::class);
    $this->artisan('pregnancies:notify-without-closure')->expectsOutput('Embarazos notificados: 0.');

    expect(Pregnancy::where('observaciones', 'like', PregnancyScenarioSeeder::MARCA.'%')->count())->toBe(6);
});

it('never seeds a prenatal control after the closing date or overlapping pregnancies', function () {
    Pregnancy::where('estado', PregnancyStatus::Finalizado)->whereNotNull('fecha_cierre')->get()->each(
        fn (Pregnancy $pregnancy) => expect($pregnancy->prenatalControls()->whereDate('fecha', '>', $pregnancy->fecha_cierre)->exists())->toBeFalse(),
    );

    Pregnancy::all()->each(fn (Pregnancy $pregnancy) => expect(Pregnancy::firstOverlapping(
        $pregnancy->patient_id,
        $pregnancy->fum,
        Pregnancy::endDateFor($pregnancy->fum, $pregnancy->estado, $pregnancy->fecha_cierre),
        $pregnancy->id,
    ))->toBeNull());
});

it('books every scheduled appointment in a free range, except those an absence left to reschedule', function () {
    $scheduled = Appointment::where('estado', AppointmentStatus::Programada)->get();
    $toReschedule = $this->agenda->appointmentsToReschedule()->modelKeys();

    expect($scheduled->count())->toBeGreaterThanOrEqual(25)
        ->and($toReschedule)->not->toBeEmpty()
        ->and(Appointment::where('estado', AppointmentStatus::Programada)->whereDate('fecha', today())->count())->toBeGreaterThan(0);

    foreach ($scheduled->reject(fn (Appointment $a) => $a->fecha->isToday() && $a->startMinutes() < 11 * 60) as $appointment) {
        $reason = $this->agenda->rangeUnavailabilityReason($appointment->fecha, $appointment->startMinutes(), $appointment->endMinutes(), $appointment);

        expect($reason === null || in_array($appointment->id, $toReschedule, true))->toBeTrue("Cita {$appointment->id}: ".($reason['mensaje'] ?? ''))
            ->and($appointment->startMinutes() % 15)->toBe(0)
            ->and($appointment->endMinutes() % 15)->toBe(0);
    }
});

it('leaves today\'s started appointments for the physician to resolve', function () {
    $started = Appointment::where('estado', AppointmentStatus::Programada)->whereDate('fecha', today())->get()
        ->filter(fn (Appointment $a) => $a->startMinutes() < 11 * 60);

    expect($started)->toHaveCount(2);

    Sanctum::actingAs(User::where('email', UserSeeder::MEDICO)->first());
    $this->patchJson("/api/appointments/{$started->first()->id}/status", ['estado' => 'no_asistio'])->assertOk();
});

it('leaves an appointment out of hours after deleting the Saturday afternoon shift', function () {
    $outOfHours = $this->agenda->appointmentsToReschedule()->firstWhere('motivo_reprogramar', 'Fuera del horario de atención');

    expect($outOfHours)->not->toBeNull()
        ->and($outOfHours->fecha->toDateString())->toBe('2026-11-07')
        ->and(BusinessHour::where('dia_semana', 6)->count())->toBe(1)
        ->and(Notification::where('tipo', 'turno_eliminado')->sole()->recipients()->count())->toBe(2);
});

it('closes the till of every past day with charges except yesterday and today', function () {
    $chargedDays = Payment::whereDate('fecha_pago', '<', today()->subDay())->get()
        ->map(fn (Payment $p) => $p->fecha_pago->toDateString())->unique()->sort()->values()->all();

    expect(CashClosing::orderBy('fecha')->get()->map(fn (CashClosing $c) => $c->fecha->toDateString())->all())->toBe($chargedDays)
        ->and(CashClosing::whereDate('fecha', '>=', today()->subDay())->exists())->toBeFalse();

    Sanctum::actingAs(User::where('email', UserSeeder::SECRETARIA)->first());
    $this->getJson('/api/cash-closing?date='.$chargedDays[array_key_last($chargedDays)])->assertOk()->assertJsonPath('data.cierre.cerrado_por.id', fn ($id) => is_int($id));
});

it('gives every attended appointment a consultation by the physician and a payment that counts', function () {
    $medico = User::where('email', UserSeeder::MEDICO)->first();
    $attended = Appointment::where('estado', AppointmentStatus::Atendida)->get();
    $consultations = Consultation::whereIn('appointment_id', $attended->modelKeys())->with('payments')->get();

    expect($attended)->not->toBeEmpty()
        ->and($attended->every(fn (Appointment $a) => $a->fecha->lt(today())))->toBeTrue()
        ->and($consultations->where('medico_id', $medico->id)->count())->toBe($attended->count())
        ->and($consultations->every(fn (Consultation $c) => $c->paymentStatus() !== 'sin_pago'))->toBeTrue();
});

it('charges payments in order, voids mistakes with a reason and leaves data for today\'s cash closing', function () {
    $payments = Payment::orderBy('numero_recibo')->get();
    // Every working day of the last week with hours already past has charges for the cash closing.
    $walkInDays = Payment::whereNull('consultation_id')->whereDate('fecha_pago', '>=', today()->subDays(7))
        ->get()->map(fn (Payment $p) => $p->fecha_pago->toDateString())->unique()->sort()->values()->all();
    $workingDays = collect(range(7, 1))->map(fn (int $d) => today()->subDays($d))
        ->filter(fn ($day) => BusinessHour::forDate($day)->isNotEmpty() && ScheduleBlock::overlappingDates($day, $day)->whereNull('hora_inicio')->doesntExist())
        ->map->toDateString()->values()->all();
    $walkInDays = array_values(array_diff($walkInDays, [today()->toDateString()]));

    expect($payments->pluck('numero_recibo')->all())->toBe(range(1, $payments->count()))
        ->and($payments->pluck('fecha_pago')->map->timestamp->all())->toBe($payments->sortBy(['fecha_pago', 'id'])->pluck('fecha_pago')->map->timestamp->all())
        ->and($payments->where('estado', PaymentStatus::Anulado)->every(fn (Payment $p) => $p->motivo_anulacion && $p->anulado_por))->toBeTrue()
        ->and($payments->where('estado', PaymentStatus::Pendiente)->every(fn (Payment $p) => $p->fecha_pago->gte(today()->subDays(3))))->toBeTrue()
        ->and($payments->every(fn (Payment $p) => $p->fecha_pago->lte(now())))->toBeTrue()
        ->and($walkInDays)->toBe($workingDays)
        ->and($payments->where('estado', PaymentStatus::Pendiente))->not->toBeEmpty();
});

it('runs the payment seeder again without duplicating charges', function () {
    $count = Payment::count();

    $this->seed(PaymentSeeder::class);

    expect(Payment::count())->toBe($count);
});

it('registers closures as the admin, absences as the physician, and notifies the secretary', function () {
    $admin = User::where('email', UserSeeder::ADMIN)->first();
    $medico = User::where('email', UserSeeder::MEDICO)->first();
    $secretaria = User::where('email', UserSeeder::SECRETARIA)->first();

    expect(ScheduleBlock::where('tipo', ScheduleBlockType::CierreConsultorio)->get()->every(fn ($b) => $b->registrado_por === $admin->id && $b->isFullDay()))->toBeTrue()
        ->and(ScheduleBlock::where('tipo', ScheduleBlockType::AusenciaMedico)->get()->every(fn ($b) => $b->registrado_por === $medico->id))->toBeTrue()
        ->and(Notification::where('tipo', 'ausencia_creada')->count())->toBeGreaterThanOrEqual(1);

    Sanctum::actingAs($secretaria);
    $this->getJson('/api/notifications')->assertOk()->assertJsonPath('data', fn (array $data) => collect($data)->pluck('tipo')->intersect(['ausencia_creada', 'turno_eliminado'])->unique()->count() === 2);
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
