<?php

use App\Enums\UserRole;
use App\Models\BusinessHour;
use App\Models\ScheduleBlock;
use App\Models\User;
use App\Policies\BusinessHourPolicy;
use App\Policies\ScheduleBlockPolicy;

test('admin and physician manage business hours; everyone can see them', function (UserRole $rol, bool $canManage) {
    $policy = new BusinessHourPolicy;
    $user = User::factory()->make(['rol' => $rol]);
    $model = BusinessHour::factory()->make();

    expect($policy->viewAny($user))->toBeTrue()
        ->and($policy->view($user, $model))->toBeTrue()
        ->and($policy->create($user))->toBe($canManage)
        ->and($policy->update($user, $model))->toBe($canManage)
        ->and($policy->delete($user, $model))->toBe($canManage);
})->with([
    'admin' => [UserRole::Admin, true],
    'medico' => [UserRole::Medico, true],
    'secretaria' => [UserRole::Secretaria, false],
]);

test('the admin manages closures and the physician only their own absences; everyone can see blocks', function () {
    $policy = new ScheduleBlockPolicy;
    $admin = User::factory()->admin()->create();
    $medico = User::factory()->medico()->create();
    $otroMedico = User::factory()->medico()->create();
    $secretaria = User::factory()->secretaria()->create();
    $cierre = ScheduleBlock::factory()->create();
    $ausencia = ScheduleBlock::factory()->ausencia($medico)->create();

    foreach ([$admin, $medico, $secretaria] as $user) {
        expect($policy->viewAny($user))->toBeTrue()->and($policy->view($user, $ausencia))->toBeTrue();
    }

    expect($policy->create($admin))->toBeTrue()
        ->and($policy->create($medico))->toBeTrue()
        ->and($policy->create($secretaria))->toBeFalse()
        ->and($policy->update($admin, $cierre))->toBeTrue()
        ->and($policy->delete($admin, $cierre))->toBeTrue()
        ->and($policy->update($admin, $ausencia))->toBeFalse()
        ->and($policy->delete($admin, $ausencia))->toBeFalse()
        ->and($policy->update($medico, $ausencia))->toBeTrue()
        ->and($policy->update($otroMedico, $ausencia))->toBeFalse()
        ->and($policy->update($medico, $cierre))->toBeFalse()
        ->and($policy->update($secretaria, $cierre))->toBeFalse();
});

test('only the physician and the secretary can see the appointments affected by a block', function (UserRole $rol, bool $canView) {
    $user = User::factory()->make(['rol' => $rol]);

    expect((new ScheduleBlockPolicy)->viewAffectedAppointments($user, ScheduleBlock::factory()->make()))->toBe($canView);
})->with([
    'admin' => [UserRole::Admin, false],
    'medico' => [UserRole::Medico, true],
    'secretaria' => [UserRole::Secretaria, true],
]);
