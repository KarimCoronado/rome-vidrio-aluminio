<?php

namespace App\Providers;

use App\Mail\Transport\BrevoTransport;
use App\Models\User;
use App\Notifications\MensajesDeCuenta;
use App\Services\Cotizador;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // El Cotizador recibe sus reglas de config/precios.php: así se resuelve igual en toda la aplicación.
        $this->app->bind(Cotizador::class, fn () => Cotizador::desdeConfig());
    }

    public function boot(): void
    {
        // Fuera de producción, cargar una relación de forma perezosa dentro de un listado
        // lanza una excepción: así un N+1 se detecta en desarrollo y en las pruebas.
        Model::preventLazyLoading(! $this->app->isProduction());

        Gate::define('manage-catalog', fn (User $user) => $user->isAdmin());

        // Transporte de correo "brevo": la API HTTPS de Brevo, porque Railway bloquea SMTP (ver config/mail.php).
        Mail::extend('brevo', function (array $config) {
            if (blank($config['key'] ?? null)) {
                throw new InvalidArgumentException('Falta la clave de la API de Brevo: define BREVO_API_KEY en el entorno.');
            }

            return new BrevoTransport($config['key'], (int) ($config['timeout'] ?? 10));
        });

        // Los correos de cuenta que manda Laravel (confirmar correo y restablecer contraseña) salen en español y con el diseño de ROME.
        VerifyEmail::toMailUsing(fn (object $usuario, string $url) => MensajesDeCuenta::verificacion($usuario, $url));
        ResetPassword::toMailUsing(fn (object $usuario, string $token) => MensajesDeCuenta::restablecer($usuario, $token));
    }
}
