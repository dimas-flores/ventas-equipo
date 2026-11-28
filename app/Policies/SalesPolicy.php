<?php

namespace App\Policies;

use App\Models\Sale;
use App\Models\User;

class SalesPolicy
{
    public function before(User $user, $ability)
    {
        if ($user->hasRole('superadmin') && $ability !== 'update') {
            return true;
        }

        if ($user->hasRole('admin') && $ability !== 'update') {
            return true;
        }
    }

    public function view(User $user, Sale $sale): bool
    {
        return (int) $user->id === (int) $sale->user_id;
    }

    public function update(User $user, Sale $sale): bool
    {
        return $user->hasRole('superadmin')
            && $sale->status === 'completed'
            && ! $sale->has_pending_cancellation;
    }

    public function delete(User $user, Sale $sale): bool
    {
        return $sale->status === 'completed'
            && $sale->cancellation_requested_at === null
            && (int) $user->id === (int) $sale->user_id;
    }
}
