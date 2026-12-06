<?php

namespace App\Listeners;

use App\Mail\BienvenidaCliente;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Mail;

/**
 * Cuando alguien confirma su correo se le da la bienvenida. Laravel descubre este listener solo,
 * por el tipo del parámetro de handle(). Los administradores no la reciben.
 */
class EnviarBienvenida
{
    public function handle(Verified $event): void
    {
        $usuario = $event->user;

        if (! $usuario instanceof User || $usuario->isAdmin()) {
            return;
        }

        // Si el correo falla, la persona ya quedó verificada: se reporta el error y no se interrumpe nada.
        rescue(fn () => Mail::to($usuario)->queue(new BienvenidaCliente($usuario)), report: true);
    }
}
