<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;

/**
 * The audit trail is for the administrator only, and it is read-only: entries are never changed.
 */
class AuditLogPolicy
{
    /**
     * Determine whether the user can view the audit trail.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    /**
     * Determine whether the user can view an entry.
     */
    public function view(User $user, AuditLog $auditLog): bool
    {
        return $user->hasRole(UserRole::Admin);
    }
}
