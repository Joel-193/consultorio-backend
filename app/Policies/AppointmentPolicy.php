<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\User;

/**
 * Appointments (RF14–RF18): the secretary schedules them and the physician
 * reads the agenda. Both can record the outcome (attended, no-show, cancelled).
 */
class AppointmentPolicy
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
    public function view(User $user, Appointment $appointment): bool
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
     * Determine whether the user can reschedule the model.
     */
    public function update(User $user, Appointment $appointment): bool
    {
        return $user->hasRole(UserRole::Secretaria);
    }

    /**
     * Determine whether the user can change the status of the model.
     */
    public function updateStatus(User $user, Appointment $appointment): bool
    {
        return $user->hasRole(UserRole::Secretaria, UserRole::Medico);
    }
}
