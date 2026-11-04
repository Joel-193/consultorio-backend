<?php

use App\Enums\UserRole;
use App\Models\Patient;
use App\Models\User;
use App\Policies\PatientPolicy;

test('patient permissions by role', function (UserRole $rol, bool $canRead, bool $canWrite) {
    $policy = new PatientPolicy;
    $user = User::factory()->make(['rol' => $rol]);
    $patient = Patient::factory()->make();

    expect($policy->viewAny($user))->toBe($canRead)
        ->and($policy->view($user, $patient))->toBe($canRead)
        ->and($policy->create($user))->toBe($canWrite)
        ->and($policy->update($user, $patient))->toBe($canWrite)
        ->and($policy->delete($user, $patient))->toBe($canWrite)
        ->and($policy->restore($user, $patient))->toBe($canWrite);
})->with([
    'secretaria' => [UserRole::Secretaria, true, true],
    'medico' => [UserRole::Medico, true, false],
    'admin' => [UserRole::Admin, false, false],
]);
