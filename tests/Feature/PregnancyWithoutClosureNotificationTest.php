<?php

use App\Enums\NotificationType;
use App\Enums\PregnancyClosureReason;
use App\Models\Notification;
use App\Models\Patient;
use App\Models\Pregnancy;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-11-08 07:00');
    $this->medico = User::factory()->medico()->create();
    $this->secretaria = User::factory()->secretaria()->create();
    $this->admin = User::factory()->admin()->create();
    $this->patient = Patient::factory()->create(['nombres' => 'Ana', 'apellidos' => 'Pérez', 'numero_historia' => 'HC-000123']);
});

it('notifies the physician about an ongoing pregnancy past 44 weeks without an outcome', function () {
    $pregnancy = Pregnancy::factory()->for($this->patient)->create(['fum' => '2025-12-01']);

    $this->artisan('pregnancies:notify-without-closure')
        ->expectsOutput('Embarazos notificados: 1.')
        ->assertSuccessful();

    $notification = Notification::sole();

    expect($notification->tipo)->toBe(NotificationType::EmbarazoSinCierre)
        ->and($notification->creado_por)->toBeNull()
        ->and($notification->mensaje)->toBe('Ana Pérez (HC-000123) lleva 48 semanas desde la FUM (01/12/2025) sin desenlace registrado. Revise si corresponde cerrar el embarazo: aborto o pérdida (espontáneo, inducido, ectópico o mola), parto o cesárea, abandono, traslado u otro.')
        ->and($notification->recipients()->pluck('user_id')->all())->toBe([$this->medico->id]);

    Sanctum::actingAs($this->medico);
    $this->getJson('/api/notifications')
        ->assertOk()
        ->assertJsonPath('data.0.tipo', 'embarazo_sin_cierre')
        ->assertJsonPath('data.0.titulo', 'Embarazo sin cierre')
        ->assertJsonPath('data.0.creado_por', null)
        ->assertJsonPath('data.0.embarazo_id', $pregnancy->id)
        ->assertJsonPath('data.0.patient_id', $this->patient->id)
        ->assertJsonPath('data.0.citas', [])
        ->assertJsonPath('data.0.leida', false);
});

it('does not notify recent, closed or deleted-patient pregnancies', function () {
    Pregnancy::factory()->for($this->patient)->create(['fum' => '2025-12-10']); // 47 weeks: notified
    Pregnancy::factory()->create(['fum' => '2026-01-01']); // 44 weeks and 3 days: notified
    Pregnancy::factory()->create(['fum' => '2026-01-10']); // 43 weeks and 1 day: recent
    Pregnancy::factory()->cerrado(PregnancyClosureReason::Abandono, 20)->create(['fum' => '2025-10-01']);
    $deleted = Patient::factory()->create();
    Pregnancy::factory()->for($deleted)->create(['fum' => '2025-10-01']);
    $deleted->delete();

    $this->artisan('pregnancies:notify-without-closure')->assertSuccessful();

    expect(Notification::count())->toBe(2);
});

it('uses more than 44 weeks since the FUM as the threshold', function () {
    Pregnancy::factory()->for($this->patient)->create(['fum' => '2025-12-28']); // 45 weeks
    $exact = Pregnancy::factory()->create(['fum' => '2026-01-04']); // exactly 44 weeks

    $this->artisan('pregnancies:notify-without-closure')->expectsOutput('Embarazos notificados: 1.');

    expect(Notification::sole()->datos['embarazo_id'])->not->toBe($exact->id);
});

it('does not notify the same pregnancy twice while it stays open', function () {
    Pregnancy::factory()->for($this->patient)->create(['fum' => '2025-12-01']);

    $this->artisan('pregnancies:notify-without-closure')->expectsOutput('Embarazos notificados: 1.');
    $this->travel(1)->days();
    $this->artisan('pregnancies:notify-without-closure')->expectsOutput('Embarazos notificados: 0.');

    expect(Notification::count())->toBe(1);
});

it('waits for an active physician before recording the notification', function () {
    $this->medico->update(['activo' => false]);
    Pregnancy::factory()->for($this->patient)->create(['fum' => '2025-12-01']);

    $this->artisan('pregnancies:notify-without-closure')->expectsOutput('Embarazos notificados: 0.');

    expect(Notification::count())->toBe(0);
});

it('marks the pregnancy as probably abandoned in its resource', function () {
    $old = Pregnancy::factory()->for($this->patient)->create(['fum' => '2025-12-01']);
    $recent = Pregnancy::factory()->create(['fum' => '2026-06-01']);
    Sanctum::actingAs($this->medico);

    $this->getJson("/api/pregnancies/{$old->id}")->assertJsonPath('data.sin_cierre_hace_mucho', true);
    $this->getJson("/api/pregnancies/{$recent->id}")->assertJsonPath('data.sin_cierre_hace_mucho', false);
});

it('schedules the check daily', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains($event->command, 'pregnancies:notify-without-closure'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 7 * * *');
});
