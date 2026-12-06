<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * El registro tiene que notarse: un visitante lo ve en el encabezado y en la invitación a cotizar,
 * y quien ya tiene sesión no vuelve a verlo.
 */
class RegistroVisibleTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_visitante_ve_crear_cuenta_en_el_encabezado_y_en_el_menu_movil(): void
    {
        $html = $this->get('/')->assertOk()->assertSee('Crear cuenta')->getContent();

        // Una vez en el encabezado de escritorio y otra en el menú que se abre en el celular.
        $this->assertGreaterThanOrEqual(2, substr_count($html, route('register')));
    }

    public function test_en_la_categoria_crear_cuenta_es_el_boton_principal_y_va_antes_que_iniciar_sesion(): void
    {
        $this->get(route('tienda.categoria', 'espejos'))
            ->assertOk()
            ->assertSeeInOrder(['Es gratis y solo toma un minuto', 'Crear cuenta', 'Inicia sesión para cotizar']);
    }

    public function test_quien_ya_tiene_sesion_no_ve_crear_cuenta_en_ninguna_pagina_publica(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['/', '/tienda', route('tienda.categoria', 'espejos')] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertDontSee('Crear cuenta')
                ->assertDontSee(route('register'), false);
        }
    }
}
