<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_cada_pagina_publica_trae_el_boton_del_modo_oscuro(): void
    {
        foreach (['/', '/tienda', '/tienda/espejos'] as $ruta) {
            $this->get($ruta)
                ->assertOk()
                ->assertSee('id="theme-toggle"', false)
                ->assertSee('aria-pressed="false"', false)
                ->assertSee('Modo oscuro');
        }
    }

    public function test_el_tema_guardado_se_aplica_antes_de_cargar_el_cuerpo_de_la_pagina(): void
    {
        // El script de la cabecera va antes del <body> para que la página no parpadee en blanco.
        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder(["localStorage.getItem('tema')", '<body'], false);
    }
}
