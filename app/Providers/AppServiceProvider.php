<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Fuera de producción, cargar una relación de forma perezosa dentro de un listado
        // lanza una excepción: así un N+1 se detecta en desarrollo y en las pruebas.
        Model::preventLazyLoading(! $this->app->isProduction());

        Gate::define('manage-catalog', fn (User $user) => $user->isAdmin());
    }
}
