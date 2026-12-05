<?php

namespace Tests\Feature;

use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    public function test_inicio_muestra_el_nombre_del_negocio(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(config('negocio.nombre'));
    }

    public function test_inicio_lista_las_categorias(): void
    {
        $respuesta = $this->get('/')->assertOk();

        foreach (config('catalogo.categorias') as $categoria) {
            $respuesta->assertSee($categoria['nombre']);
        }
    }

    public function test_tienda_lista_todas_las_categorias(): void
    {
        $respuesta = $this->get('/tienda')->assertOk();

        foreach (config('catalogo.categorias') as $categoria) {
            $respuesta->assertSee($categoria['nombre']);
        }
    }

    public function test_tienda_muestra_el_aviso_de_whatsapp(): void
    {
        $this->get('/tienda')
            ->assertOk()
            ->assertSee('Para saber más detalles de la cotización escribir a este número de WhatsApp')
            ->assertSee(config('negocio.whatsapp_url'), false);
    }
}
