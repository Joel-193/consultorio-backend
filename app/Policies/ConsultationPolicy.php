<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Consultation;
use App\Models\User;

/**
 * Consultations (RF10–RF13) are clinical data (LOPDP): only the physician can
 * read or register them, and only their author can correct them. They are
 * never deleted.
 */
class ConsultationPolicy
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
    public function view(User $user, Consultation $consultation): bool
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
     * Determine whether the user can update the model: only the physician who wrote it.
     */
    public function update(User $user, Consultation $consultation): bool
    {
        return $user->hasRole(UserRole::Medico) && $consultation->medico_id === $user->id;
    }
}
