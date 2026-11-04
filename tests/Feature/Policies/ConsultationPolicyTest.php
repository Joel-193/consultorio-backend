<?php

use App\Enums\UserRole;
use App\Models\Consultation;
use App\Models\User;
use App\Policies\ConsultationPolicy;

test('consultation permissions by role', function (UserRole $rol, bool $allowed) {
    $policy = new ConsultationPolicy;
    $user = User::factory()->create(['rol' => $rol]);
    $consultation = Consultation::factory()->make(['medico_id' => $user->id]);

    expect($policy->viewAny($user))->toBe($allowed)
        ->and($policy->view($user, $consultation))->toBe($allowed)
        ->and($policy->create($user))->toBe($allowed)
        ->and($policy->update($user, $consultation))->toBe($allowed);
})->with([
    'medico' => [UserRole::Medico, true],
    'secretaria' => [UserRole::Secretaria, false],
    'admin' => [UserRole::Admin, false],
]);

test('only the author can update a consultation', function () {
    $author = User::factory()->medico()->create();
    $otherPhysician = User::factory()->medico()->create();
    $consultation = Consultation::factory()->make(['medico_id' => $author->id]);

    expect((new ConsultationPolicy)->update($author, $consultation))->toBeTrue()
        ->and((new ConsultationPolicy)->update($otherPhysician, $consultation))->toBeFalse();
});
