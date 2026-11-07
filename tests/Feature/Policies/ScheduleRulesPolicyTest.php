<?php

use App\Enums\UserRole;
use App\Models\BusinessHour;
use App\Models\ScheduleBlock;
use App\Models\User;
use App\Policies\BusinessHourPolicy;
use App\Policies\ScheduleBlockPolicy;

test('admin and physician manage business hours and blocks; everyone can see them', function (string $policyClass, string $modelClass, UserRole $rol, bool $canManage) {
    $policy = new $policyClass;
    $user = User::factory()->make(['rol' => $rol]);
    $model = $modelClass::factory()->make();

    expect($policy->viewAny($user))->toBeTrue()
        ->and($policy->view($user, $model))->toBeTrue()
        ->and($policy->create($user))->toBe($canManage)
        ->and($policy->update($user, $model))->toBe($canManage)
        ->and($policy->delete($user, $model))->toBe($canManage);
})->with([
    'business hours' => [BusinessHourPolicy::class, BusinessHour::class],
    'blocks' => [ScheduleBlockPolicy::class, ScheduleBlock::class],
])->with([
    'admin' => [UserRole::Admin, true],
    'medico' => [UserRole::Medico, true],
    'secretaria' => [UserRole::Secretaria, false],
]);

test('only the physician and the secretary can see the appointments affected by a block', function (UserRole $rol, bool $canView) {
    $user = User::factory()->make(['rol' => $rol]);

    expect((new ScheduleBlockPolicy)->viewAffectedAppointments($user, ScheduleBlock::factory()->make()))->toBe($canView);
})->with([
    'admin' => [UserRole::Admin, false],
    'medico' => [UserRole::Medico, true],
    'secretaria' => [UserRole::Secretaria, true],
]);
