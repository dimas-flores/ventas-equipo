<?php

namespace App\Policies;

use App\Models\CashBox;
use App\Models\User;

class CashBoxPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdministrator();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, CashBox $cashBox): bool
    {
        return $user->isAdministrator();
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function update(User $user, CashBox $cashBox): bool
    {
        return $user->hasRole('superadmin');
    }

    public function close(User $user, CashBox $cashBox): bool
    {
        return $user->isAdministrator();
    }

    /**
     * Determine whether the user can delete the model.
     * Only admins can delete cash boxes
     */
    public function delete(User $user, CashBox $cashBox): bool
    {
        return $user->isAdministrator();
    }
}
