<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Patient;
use App\Models\User;

/**
 * Basic patient data (RF05–RF08): the secretary manages it and the physician
 * can read it. Administrators only manage users and configuration.
 */
class PatientPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Secretaria, UserRole::Medico);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Patient $patient): bool
    {
        return $user->hasRole(UserRole::Secretaria, UserRole::Medico);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Secretaria);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Patient $patient): bool
    {
        return $user->hasRole(UserRole::Secretaria);
    }

    /**
     * Determine whether the user can soft delete the model.
     */
    public function delete(User $user, Patient $patient): bool
    {
        return $user->hasRole(UserRole::Secretaria);
    }

    /**
     * Determine whether the user can restore a soft deleted patient.
     */
    public function restore(User $user, Patient $patient): bool
    {
        return $user->hasRole(UserRole::Secretaria);
    }
}
