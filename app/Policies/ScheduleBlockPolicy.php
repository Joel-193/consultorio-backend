<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\ScheduleBlock;
use App\Models\User;

/**
 * Blocked days (RF27): the administrator and the physician manage them; the secretary
 * can only see them.
 */
class ScheduleBlockPolicy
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
    public function view(User $user, ScheduleBlock $scheduleBlock): bool
    {
        return true;
    }

    /**
     * Determine whether the user can list the appointments a block affects. The
     * administrator has no access to appointments or patients.
     */
    public function viewAffectedAppointments(User $user, ScheduleBlock $scheduleBlock): bool
    {
        return $user->hasRole(UserRole::Medico, UserRole::Secretaria);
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
    public function update(User $user, ScheduleBlock $scheduleBlock): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Medico);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ScheduleBlock $scheduleBlock): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Medico);
    }
}
