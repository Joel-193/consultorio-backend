<?php

use App\Models\AuditLog;
use App\Models\MedicalHistory;
use App\Models\Patient;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-11-10 10:00');
    $this->admin = User::factory()->admin()->create();
    $this->medico = User::factory()->medico()->create();
    $this->patient = Patient::factory()->create();
});

it('returns 401 when no token is provided', function () {
    $this->getJson('/api/audit-logs')->assertUnauthorized();
});

it('returns 403 to the physician and the secretary', function () {
    Sanctum::actingAs($this->medico);
    $this->getJson('/api/audit-logs')->assertForbidden();

    Sanctum::actingAs(User::factory()->secretaria()->create());
    $this->getJson('/api/audit-logs')->assertForbidden();
});

it('lists the entries to the administrator, most recent first and paginated', function () {
    AuditLog::factory()->count(25)->create(['user_id' => $this->medico->id]);
    Sanctum::actingAs($this->admin);

    $this->getJson('/api/audit-logs')
        ->assertOk()
        ->assertJsonCount(20, 'data')
        ->assertJsonPath('meta.total', 25)
        ->assertJsonPath('data.0.usuario.id', $this->medico->id);

    $this->getJson('/api/audit-logs?per_page=5')->assertJsonCount(5, 'data');
});

it('filters by user, action, record type and period', function () {
    AuditLog::factory()->create(['user_id' => $this->medico->id, 'accion' => 'ver', 'auditable_type' => MedicalHistory::class, 'auditable_id' => 1, 'created_at' => '2026-11-03 09:00']);
    AuditLog::factory()->create(['user_id' => $this->medico->id, 'accion' => 'login', 'auditable_type' => User::class, 'auditable_id' => $this->medico->id, 'created_at' => '2026-11-08 09:00']);
    AuditLog::factory()->create(['user_id' => $this->admin->id, 'accion' => 'ver', 'auditable_type' => MedicalHistory::class, 'auditable_id' => 2, 'created_at' => '2026-11-08 09:00']);
    Sanctum::actingAs($this->admin);

    $this->getJson("/api/audit-logs?user_id={$this->medico->id}")->assertJsonPath('meta.total', 2);
    $this->getJson('/api/audit-logs?accion=ver')->assertJsonPath('meta.total', 2);
    $this->getJson('/api/audit-logs?auditable_type='.urlencode(MedicalHistory::class))->assertJsonPath('meta.total', 2);
    $this->getJson('/api/audit-logs?from=2026-11-04&to=2026-11-08')->assertJsonPath('meta.total', 2);
    $this->getJson('/api/audit-logs?user_id='.$this->admin->id.'&accion=ver&from=2026-11-08&to=2026-11-08')
        ->assertJsonPath('meta.total', 1);
});

it('shows which fields changed but never their values', function () {
    AuditLog::factory()->create([
        'user_id' => $this->medico->id,
        'accion' => 'actualizar',
        'auditable_type' => MedicalHistory::class,
        'auditable_id' => 1,
        'valores_anteriores' => ['alergias' => 'Penicilina'],
        'valores_nuevos' => ['alergias' => 'Ninguna'],
        'ip' => '10.0.0.5',
    ]);
    Sanctum::actingAs($this->admin);

    $this->getJson('/api/audit-logs')
        ->assertOk()
        ->assertJsonPath('data.0.campos_cambiados', ['alergias'])
        ->assertJsonPath('data.0.registro.tipo', MedicalHistory::class)
        ->assertJsonPath('data.0.ip', '10.0.0.5')
        ->assertJsonMissingPath('data.0.valores_anteriores')
        ->assertJsonMissingPath('data.0.valores_nuevos')
        ->assertDontSee('Penicilina')
        ->assertDontSee('Ninguna');
});

it('rejects an unknown action or an inverted period', function () {
    Sanctum::actingAs($this->admin);

    $this->getJson('/api/audit-logs?accion=borrar')->assertUnprocessable()->assertJsonValidationErrors('accion');
    $this->getJson('/api/audit-logs?from=2026-11-08&to=2026-11-01')->assertUnprocessable()->assertJsonValidationErrors('to');
});
