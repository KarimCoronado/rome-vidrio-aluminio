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

    public function test_la_tienda_muestra_la_descripcion_de_una_categoria_si_esta_configurada(): void
    {
        config(['catalogo.categorias.espejos.descripcion' => 'Espejos a la medida de tu espacio']);

        $this->get('/tienda')
            ->assertOk()
            ->assertSee('Espejos a la medida de tu espacio');
    }

    public function test_el_encabezado_muestra_el_logo_junto_al_nombre_del_negocio(): void
    {
        $logo = config('negocio.logos.encabezado');

        $this->get('/')
            ->assertOk()
            ->assertSee(asset($logo['archivo']), false)
            ->assertSee(config('negocio.nombre'));
    }

    public function test_el_inicio_muestra_el_logo_grande_arriba_del_lema(): void
    {
        $logo = config('negocio.logos.portada');

        $this->get('/')
            ->assertOk()
            ->assertSee($logo['alt'])
            ->assertSeeInOrder([asset($logo['archivo']), config('negocio.eslogan')], false);
    }

    public function test_los_logos_existen_y_miden_lo_que_dice_la_configuracion(): void
    {
        foreach (config('negocio.logos') as $nombre => $logo) {
            $ruta = public_path($logo['archivo']);

            $this->assertFileExists($ruta, "Falta el logo «{$nombre}».");

            [$ancho, $alto] = getimagesize($ruta);

            $this->assertSame([$logo['ancho'], $logo['alto']], [$ancho, $alto], "Medidas del logo «{$nombre}».");
        }
    }

    public function test_la_portada_menciona_a_los_proveedores_si_estan_configurados(): void
    {
        config(['negocio.proveedores' => ['Proveedor Uno', 'Proveedor Dos']]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Proveedores:')
            ->assertSee('Proveedor Uno · Proveedor Dos');
    }

    public function test_sin_proveedores_la_portada_no_muestra_la_linea(): void
    {
        config(['negocio.proveedores' => []]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Proveedores:');
    }

    public function test_los_nombres_de_proveedores_se_escapan_en_la_pagina(): void
    {
        config(['negocio.proveedores' => ['<b>Proveedor</b>']]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('<b>Proveedor</b>', false)
            ->assertSee('&lt;b&gt;Proveedor&lt;/b&gt;', false);
    }
}
