<?php

use App\Models\AuditLog;
use App\Models\Patient;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->secretaria = User::factory()->secretaria()->create();
});

it('records a patient update with the changed field names and values', function () {
    Sanctum::actingAs($this->secretaria);
    $patient = Patient::factory()->create(['telefono' => '0911111111']);

    $this->patchJson("/api/patients/{$patient->id}", ['telefono' => '0987654321'])->assertOk();

    $entry = AuditLog::where('accion', 'actualizar')->where('auditable_id', $patient->id)->sole();
    expect($entry->user_id)->toBe($this->secretaria->id)
        ->and($entry->auditable_type)->toBe(Patient::class)
        ->and($entry->valores_anteriores)->toBe(['telefono' => '0911111111'])
        ->and($entry->valores_nuevos)->toBe(['telefono' => '0987654321']);
});

it('does not record a patient update without changes', function () {
    Sanctum::actingAs($this->secretaria);
    $patient = Patient::factory()->create(['telefono' => '0911111111']);

    $this->patchJson("/api/patients/{$patient->id}", ['telefono' => '0911111111'])->assertOk();

    expect(AuditLog::where('auditable_id', $patient->id)->count())->toBe(0);
});

it('records the deletion and the restoration of a patient', function () {
    Sanctum::actingAs($this->secretaria);
    $patient = Patient::factory()->create();

    $this->deleteJson("/api/patients/{$patient->id}")->assertNoContent();
    $this->postJson("/api/patients/{$patient->id}/restore")->assertOk();

    expect(AuditLog::where('accion', 'eliminar')->where('auditable_id', $patient->id)->exists())->toBeTrue()
        ->and(AuditLog::where('accion', 'restaurar')->where('auditable_id', $patient->id)->exists())->toBeTrue();
});

it('records a password change without the password value', function () {
    Sanctum::actingAs($this->admin);
    $user = User::factory()->medico()->create();

    $this->patchJson("/api/users/{$user->id}", ['password' => 'NuevaClave2026'])->assertOk();

    $entry = AuditLog::where('accion', 'actualizar')->where('auditable_id', $user->id)->sole();
    expect($entry->valores_nuevos)->toBe(['password' => null])
        ->and($entry->valores_anteriores)->toBe(['password' => null])
        ->and(json_encode($entry->valores_nuevos))->not->toContain('NuevaClave2026');
});

it('records the deactivation of a user as an update of activo', function () {
    Sanctum::actingAs($this->admin);
    $user = User::factory()->medico()->create();

    $this->deleteJson("/api/users/{$user->id}")->assertNoContent();

    $entry = AuditLog::where('accion', 'actualizar')->where('auditable_id', $user->id)->sole();
    expect($entry->valores_anteriores)->toBe(['activo' => true])
        ->and($entry->valores_nuevos)->toBe(['activo' => false]);
});

it('lists the new actions for the administrator', function () {
    Sanctum::actingAs($this->secretaria);
    $patient = Patient::factory()->create();
    $this->deleteJson("/api/patients/{$patient->id}")->assertNoContent();

    Sanctum::actingAs($this->admin);
    $this->getJson('/api/audit-logs?accion=eliminar')
        ->assertOk()
        ->assertJsonPath('data.0.registro.id', $patient->id);
});
