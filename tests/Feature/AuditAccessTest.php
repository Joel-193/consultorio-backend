<?php

use App\Models\AuditLog;
use App\Models\Consultation;
use App\Models\MedicalHistory;
use App\Models\Patient;
use App\Models\Pregnancy;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-11-10 10:00');
    $this->medico = User::factory()->medico()->create(['email' => 'medico@clinica.test']);
    $this->patient = Patient::factory()->create();
});

it('records a successful login with the user and the IP, and never the password', function () {
    $this->postJson('/api/login', ['email' => 'medico@clinica.test', 'password' => 'password'])->assertOk();

    $log = AuditLog::where('accion', 'login')->sole();

    expect($log->user_id)->toBe($this->medico->id)
        ->and($log->auditable_type)->toBe(User::class)
        ->and($log->auditable_id)->toBe($this->medico->id)
        ->and($log->ip)->not->toBeNull()
        ->and(json_encode($log->getAttributes()))->not->toContain('password');
});

it('records a failed login with the email but no user, and keeps the same answer', function () {
    $this->postJson('/api/login', ['email' => 'nadie@clinica.test', 'password' => 'incorrecta'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    $log = AuditLog::where('accion', 'login_fallido')->sole();

    expect($log->user_id)->toBeNull()
        ->and($log->auditable_id)->toBeNull()
        ->and($log->valores_nuevos)->toBe(['email' => 'nadie@clinica.test'])
        ->and(json_encode($log->getAttributes()))->not->toContain('incorrecta');
});

it('records a failed login of a wrong password for an existing user', function () {
    $this->postJson('/api/login', ['email' => 'medico@clinica.test', 'password' => 'incorrecta'])->assertUnprocessable();

    expect(AuditLog::where('accion', 'login_fallido')->sole()->valores_nuevos)->toBe(['email' => 'medico@clinica.test']);
});

it('records the logout of the user who closed the session', function () {
    Sanctum::actingAs($this->medico);

    $this->postJson('/api/logout')->assertNoContent();

    expect(AuditLog::where('accion', 'logout')->sole()->user_id)->toBe($this->medico->id);
});

it('records each clinical read with the user and the record read', function () {
    $history = MedicalHistory::factory()->for($this->patient)->create();
    $consultation = Consultation::factory()->for($this->patient)->create(['medico_id' => $this->medico->id]);
    $pregnancy = Pregnancy::factory()->for($this->patient)->create();
    Sanctum::actingAs($this->medico);

    $this->getJson("/api/patients/{$this->patient->id}/history")->assertOk();
    $this->getJson("/api/consultations/{$consultation->id}")->assertOk();
    $this->getJson("/api/pregnancies/{$pregnancy->id}")->assertOk();

    $reads = AuditLog::where('accion', 'ver')->orderBy('id')->get();

    expect($reads->pluck('auditable_type')->all())->toBe([MedicalHistory::class, Consultation::class, Pregnancy::class])
        ->and($reads->pluck('auditable_id')->all())->toBe([$history->id, $consultation->id, $pregnancy->id])
        ->and($reads->pluck('user_id')->unique()->all())->toBe([$this->medico->id]);
});

it('does not record reads of listings, and does not record denied reads', function () {
    Sanctum::actingAs(User::factory()->secretaria()->create());
    $consultation = Consultation::factory()->for($this->patient)->create(['medico_id' => $this->medico->id]);

    $this->getJson('/api/patients')->assertOk();
    $this->getJson("/api/consultations/{$consultation->id}")->assertForbidden();

    expect(AuditLog::where('accion', 'ver')->count())->toBe(0);
});
