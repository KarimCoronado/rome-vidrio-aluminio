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

    public function test_inicio_muestra_los_datos_de_contacto_del_negocio(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(config('negocio.telefono'))
            ->assertSee(config('negocio.correo'))
            ->assertSee('Plutarco Elías Calles 265A');
    }

    public function test_inicio_muestra_los_grupos_de_servicios(): void
    {
        $respuesta = $this->get('/')->assertOk();

        foreach (array_keys(config('negocio.servicios')) as $grupo) {
            $respuesta->assertSee($grupo);
        }
    }

    public function test_el_pie_enlaza_a_las_redes_sociales(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(config('negocio.instagram_url'), false)
            ->assertSee(config('negocio.facebook_url'), false);
    }
}
