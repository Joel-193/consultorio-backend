<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\BusinessHour;
use App\Models\User;

/**
 * Business hours (RF26): the administrator and the physician manage them; the secretary
 * can only see them.
 */
class BusinessHourPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, BusinessHour $businessHour): bool
    {
        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Medico);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, BusinessHour $businessHour): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Medico);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, BusinessHour $businessHour): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Medico);
    }
}
