<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Policies\UserPolicy;

test('only administrators can manage users', function (UserRole $rol, bool $allowed) {
    $policy = new UserPolicy;
    $user = User::factory()->create(['rol' => $rol]);
    $other = User::factory()->create();

    expect($policy->viewAny($user))->toBe($allowed)
        ->and($policy->view($user, $other))->toBe($allowed)
        ->and($policy->create($user))->toBe($allowed)
        ->and($policy->update($user, $other))->toBe($allowed)
        ->and($policy->delete($user, $other))->toBe($allowed);
})->with([
    'admin' => [UserRole::Admin, true],
    'medico' => [UserRole::Medico, false],
    'secretaria' => [UserRole::Secretaria, false],
]);

test('an administrator cannot deactivate themselves', function () {
    $admin = User::factory()->admin()->create();

    expect((new UserPolicy)->delete($admin, $admin))->toBeFalse();
});
