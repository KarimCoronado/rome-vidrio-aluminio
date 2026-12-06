<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Str;

/**
 * Los correos de cuenta que Laravel manda por su cuenta (confirmar el correo y restablecer la contraseña),
 * redactados en español y con el diseño de ROME. Se enganchan en AppServiceProvider con toMailUsing:
 * así siguen siendo las notificaciones de Laravel y solo cambia lo que dice el mensaje.
 */
class MensajesDeCuenta
{
    /** Correo para confirmar la dirección al registrarse. $url es el enlace firmado que genera Laravel. */
    public static function verificacion(object $usuario, string $url): MailMessage
    {
        $datos = ['nombre' => Str::before($usuario->name, ' '), 'url' => $url, 'minutos' => (int) config('auth.verification.expire', 60)];

        return (new MailMessage)
            ->subject('Confirma tu correo en '.config('negocio.nombre'))
            ->view('mail.verificar-correo', $datos)
            ->text('mail.texto.verificar-correo', $datos);
    }

    /** Correo con el enlace para elegir una contraseña nueva. */
    public static function restablecer(object $usuario, string $token): MailMessage
    {
        $url = url(route('password.reset', ['token' => $token, 'email' => $usuario->getEmailForPasswordReset()], false));
        $minutos = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);
        $datos = ['nombre' => Str::before($usuario->name, ' '), 'url' => $url, 'minutos' => $minutos];

        return (new MailMessage)
            ->subject('Restablece tu contraseña de '.config('negocio.nombre'))
            ->view('mail.restablecer-contrasena', $datos)
            ->text('mail.texto.restablecer-contrasena', $datos);
    }
}
