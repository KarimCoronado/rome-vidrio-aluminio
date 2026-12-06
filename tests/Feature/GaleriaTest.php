<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GaleriaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Categorías que todavía no tienen foto de portada: mientras el taller no la entregue, el sitio
     * muestra el icono de línea. Al copiar la foto a public/images/categorias/{slug}.jpg, la categoría
     * se quita de esta lista y la prueba vuelve a exigirle portada.
     */
    private const SIN_PORTADA_POR_AHORA = ['policarbonato'];

    public function test_cada_categoria_tiene_su_foto_de_portada(): void
    {
        $slugs = array_diff(array_keys(config('catalogo.categorias')), self::SIN_PORTADA_POR_AHORA);

        foreach ($slugs as $slug) {
            $this->assertFileExists(public_path("images/categorias/{$slug}.jpg"), "Falta la portada de la categoría {$slug}.");
        }
    }

    public function test_la_lista_de_categorias_sin_portada_solo_nombra_categorias_del_catalogo(): void
    {
        $sobrantes = array_diff(self::SIN_PORTADA_POR_AHORA, array_keys(config('catalogo.categorias')));

        $this->assertSame([], array_values($sobrantes), 'SIN_PORTADA_POR_AHORA menciona categorías que no existen en config/catalogo.php.');
    }

    public function test_una_categoria_sin_foto_de_portada_muestra_el_icono_y_no_una_imagen_rota(): void
    {
        config(['catalogo.categorias.prueba-sin-foto' => ['nombre' => 'Prueba sin foto', 'precio' => 'manual']]);

        foreach (['/', '/tienda'] as $ruta) {
            $this->get($ruta)
                ->assertOk()
                ->assertSee('Prueba sin foto')
                ->assertDontSee('images/categorias/prueba-sin-foto.jpg', false);
        }
    }

    public function test_la_galeria_solo_usa_categorias_del_catalogo(): void
    {
        $sobrantes = array_diff(array_keys(config('galeria.trabajos')), array_keys(config('catalogo.categorias')));

        $this->assertSame([], array_values($sobrantes), 'config/galeria.php menciona categorías que no existen en config/catalogo.php.');
    }

    public function test_las_fotos_de_la_galeria_existen_pesan_poco_y_miden_lo_que_dice_la_configuracion(): void
    {
        foreach (config('galeria.trabajos') as $slug => $trabajos) {
            foreach ($trabajos as $trabajo) {
                $this->assertFileExists(public_path($trabajo['grande']));
                $this->assertFileExists(public_path($trabajo['mini']));
                $this->assertNotSame('', trim($trabajo['alt']), "Una foto de {$slug} no tiene texto alternativo.");

                // Una foto de más de 500 KB haría lenta la página en un celular.
                $this->assertLessThan(500 * 1024, filesize(public_path($trabajo['grande'])), $trabajo['grande']);

                [$ancho, $alto] = getimagesize(public_path($trabajo['mini']));
                $this->assertSame([$trabajo['ancho'], $trabajo['alto']], [$ancho, $alto], "Las medidas de {$trabajo['mini']} no coinciden con la configuración.");
            }
        }

        $fachada = config('galeria.fachada');
        [$ancho, $alto] = getimagesize(public_path($fachada['archivo']));
        $this->assertSame([$fachada['ancho'], $fachada['alto']], [$ancho, $alto]);
    }

    public function test_la_pagina_de_una_categoria_muestra_sus_trabajos_realizados(): void
    {
        foreach (config('galeria.trabajos') as $slug => $trabajos) {
            $respuesta = $this->get("/tienda/{$slug}")
                ->assertOk()
                ->assertSee('Trabajos realizados');

            foreach ($trabajos as $trabajo) {
                $respuesta
                    ->assertSee($trabajo['alt'])
                    ->assertSee(asset($trabajo['mini']), false)
                    ->assertSee(asset($trabajo['grande']), false);
            }
        }
    }

    public function test_una_categoria_sin_fotos_no_muestra_la_seccion_de_trabajos(): void
    {
        config(['galeria.trabajos.ventanas' => []]);

        $this->get('/tienda/ventanas')
            ->assertOk()
            ->assertDontSee('Trabajos realizados');
    }

    public function test_el_inicio_muestra_la_fachada_del_taller(): void
    {
        $fachada = config('galeria.fachada');

        $this->get('/')
            ->assertOk()
            ->assertSee(asset($fachada['archivo']), false)
            ->assertSee($fachada['alt'])
            ->assertSee('fetchpriority="high"', false);
    }
}
