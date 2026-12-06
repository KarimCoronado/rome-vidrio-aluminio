<?php

namespace App\Policies;

use App\Models\Quote;
use App\Models\User;

class QuotePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Quote $quote): bool
    {
        return $user->isAdmin() || $quote->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Quote $quote): bool
    {
        // Una cotización cancelada es solo registro: ya no se revisa ni se responde.
        return $user->isAdmin() && ! $quote->trashed();
    }

    public function delete(User $user, Quote $quote): bool
    {
        return $user->isAdmin()
            || ($quote->user_id === $user->id && $quote->status === 'pendiente');
    }
}