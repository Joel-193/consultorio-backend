<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Payment;
use App\Models\User;

/**
 * Payments (RF19–RF21): the secretary registers, confirms and voids them; the
 * administrator sees only the totals of the cash closing (B-15). The physician only sees whether a consultation
 * was paid, through the consultation itself.
 */
class PaymentPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Secretaria);
    }

    /**
     * Totals and the cash closing: the secretary and the administrator (never the payment list for the administrator).
     */
    public function viewCashClosing(User $user): bool
    {
        return $user->hasRole(UserRole::Secretaria, UserRole::Admin);
    }

    /**
     * Determine whether the user can view the model and its receipt.
     */
    public function view(User $user, Payment $payment): bool
    {
        return $user->hasRole(UserRole::Secretaria);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Secretaria);
    }

    /**
     * Determine whether the user can confirm that a transfer arrived.
     */
    public function confirm(User $user, Payment $payment): bool
    {
        return $user->hasRole(UserRole::Secretaria);
    }

    /**
     * Determine whether the user can void the payment.
     */
    public function void(User $user, Payment $payment): bool
    {
        return $user->hasRole(UserRole::Secretaria);
    }

    /**
     * Determine whether the user can close the till of a day (snapshot of its totals).
     */
    public function closeCash(User $user): bool
    {
        return $user->hasRole(UserRole::Secretaria);
    }
}
