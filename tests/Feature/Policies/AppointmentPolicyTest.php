<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\User;
use App\Policies\AppointmentPolicy;

test('appointment permissions by role', function (UserRole $rol, bool $canRead, bool $canSchedule, bool $canChangeStatus) {
    $policy = new AppointmentPolicy;
    $user = User::factory()->make(['rol' => $rol]);
    $appointment = Appointment::factory()->make();

    expect($policy->viewAny($user))->toBe($canRead)
        ->and($policy->view($user, $appointment))->toBe($canRead)
        ->and($policy->create($user))->toBe($canSchedule)
        ->and($policy->update($user, $appointment))->toBe($canSchedule)
        ->and($policy->updateStatus($user, $appointment))->toBe($canChangeStatus);
})->with([
    'secretaria' => [UserRole::Secretaria, true, true, true],
    'medico' => [UserRole::Medico, true, false, true],
    'admin' => [UserRole::Admin, false, false, false],
]);
