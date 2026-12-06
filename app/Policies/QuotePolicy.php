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

    /**
     * Ver y descargar las fotos: el dueño o el administrador. El taller sigue viendo las de una cotización
     * cancelada (es su registro); el cliente ya no, porque para él esa cotización dejó de existir.
     */
    public function viewPhotos(User $user, Quote $quote): bool
    {
        return $user->isAdmin()
            || ($quote->user_id === $user->id && ! $quote->trashed());
    }

    /**
     * Agregar o quitar fotos: solo el dueño y mientras el taller no haya respondido, porque después
     * las fotos son parte de lo que se cotizó. El administrador consulta pero no toca lo que subió el cliente.
     */
    public function managePhotos(User $user, Quote $quote): bool
    {
        return $quote->user_id === $user->id
            && $quote->status === 'pendiente'
            && ! $quote->trashed();
    }
}
