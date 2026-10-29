<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\MedicalHistory;
use App\Models\User;

/**
 * Clinical data is confidential (LOPDP): only the physician can read or edit it.
 */
class MedicalHistoryPolicy
{
    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, MedicalHistory $medicalHistory): bool
    {
        return $user->hasRole(UserRole::Medico);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, MedicalHistory $medicalHistory): bool
    {
        return $user->hasRole(UserRole::Medico);
    }
}
