<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // En Railway la aplicación está detrás de un proxy que termina el HTTPS y cambia de dirección, así que
        // no hay una IP fija que listar: se confía en él. Sin esto los enlaces saldrían con http:// y todos los
        // visitantes tendrían la misma IP (la del proxy), con lo que el límite de intentos de inicio de sesión
        // bloquearía a todos a la vez.
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
