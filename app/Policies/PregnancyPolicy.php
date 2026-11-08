<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Pregnancy;
use App\Models\User;

/**
 * Pregnancies and their prenatal controls are clinical data (LOPDP): only the
 * physician can read, register or correct them. They are never deleted.
 */
class PregnancyPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Medico);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Pregnancy $pregnancy): bool
    {
        return $user->hasRole(UserRole::Medico);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Medico);
    }

    /**
     * Determine whether the user can update the model or register its prenatal controls.
     */
    public function update(User $user, Pregnancy $pregnancy): bool
    {
        return $user->hasRole(UserRole::Medico);
    }
}
