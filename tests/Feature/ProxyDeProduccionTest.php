<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * En Railway la aplicación está detrás de un proxy que termina el HTTPS y le pasa la petición por HTTP.
 * Sin confiar en ese proxy, los enlaces saldrían con http:// y todos los visitantes tendrían la misma IP
 * (la del proxy), así que el límite de intentos de inicio de sesión bloquearía a todos a la vez.
 */
class ProxyDeProduccionTest extends TestCase
{
    public function test_detras_del_proxy_los_enlaces_salen_con_https_y_el_dominio_publico(): void
    {
        $this->withHeaders(['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'rome.up.railway.app', 'X-Forwarded-For' => '203.0.113.7'])
            ->get(route('login', absolute: false))
            ->assertOk()
            ->assertSee('action="https://rome.up.railway.app/login"', false);
    }

    public function test_la_ip_del_visitante_se_toma_del_encabezado_del_proxy(): void
    {
        Route::get('/_prueba-ip', fn (Request $peticion) => $peticion->ip());

        $this->withHeaders(['X-Forwarded-For' => '203.0.113.7'])
            ->get('/_prueba-ip')
            ->assertOk()
            ->assertSee('203.0.113.7');
    }
}
