<?php

namespace App\Policies;

use App\Enums\ScheduleBlockType;
use App\Enums\UserRole;
use App\Models\ScheduleBlock;
use App\Models\User;

/**
 * Blocked days (RF27): the administrator manages clinic closures, the physician manages their
 * own absences, and the secretary can only see both. Everyone can read every block.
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
     * Determine whether the user can create models. The type comes from the role: the
     * administrator registers clinic closures and the physician registers absences.
     */
    public function create(User $user): bool
    {
        return ScheduleBlockType::forRole($user->rol) !== null;
    }

    /**
     * Determine whether the user can update the model (also "Terminar ahora"): the
     * administrator manages the closures and the physician only their own absences.
     */
    public function update(User $user, ScheduleBlock $scheduleBlock): bool
    {
        return $scheduleBlock->isAbsence()
            ? $user->hasRole(UserRole::Medico) && $scheduleBlock->registrado_por === $user->getKey()
            : $user->hasRole(UserRole::Admin);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ScheduleBlock $scheduleBlock): bool
    {
        return $this->update($user, $scheduleBlock);
    }
}
