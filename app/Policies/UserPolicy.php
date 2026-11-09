<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

/**
 * User management is restricted to administrators (RF02).
 */
class UserPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, User $model): bool
    {
        return $user->hasRole(UserRole::Admin);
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
    public function update(User $user, User $model): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    /**
     * Determine whether the user can change the model's photo: admins any, everyone else their own.
     */
    public function updatePhoto(User $user, User $model): bool
    {
        return $user->hasRole(UserRole::Admin) || $user->is($model);
    }

    /**
     * Determine whether the user can deactivate the model. Admins cannot deactivate themselves.
     */
    public function delete(User $user, User $model): bool
    {
        return $user->hasRole(UserRole::Admin) && $user->isNot($model);
    }
}
