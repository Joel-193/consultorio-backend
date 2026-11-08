<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\ConsultationType;
use App\Models\User;

/**
 * Consultation types: every role can read the catalog (the secretary picks a type when
 * booking), but only the administrator creates, edits or deactivates them.
 */
class ConsultationTypePolicy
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
    public function view(User $user, ConsultationType $consultationType): bool
    {
        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ConsultationType $consultationType): bool
    {
        return $user->hasRole(UserRole::Admin);
    }
}
