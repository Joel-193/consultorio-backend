<?php

use App\Enums\UserRole;
use App\Models\MedicalHistory;
use App\Models\User;
use App\Policies\MedicalHistoryPolicy;

test('only the physician can read or edit the medical history', function (UserRole $rol, bool $allowed) {
    $policy = new MedicalHistoryPolicy;
    $user = User::factory()->make(['rol' => $rol]);
    $history = MedicalHistory::factory()->make();

    expect($policy->view($user, $history))->toBe($allowed)
        ->and($policy->update($user, $history))->toBe($allowed);
})->with([
    'medico' => [UserRole::Medico, true],
    'secretaria' => [UserRole::Secretaria, false],
    'admin' => [UserRole::Admin, false],
]);
