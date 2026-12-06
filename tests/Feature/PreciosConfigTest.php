<?php

namespace Tests\Feature;

use App\Services\Cotizador;
use Tests\TestCase;

/**
 * Comprueba que el Cotizador que usa la aplicación lee sus reglas de config/precios.php
 * y de config/catalogo.php, para que cambiar un precio sea editar un archivo y no el código.
 */
class PreciosConfigTest extends TestCase
{
    public function test_desde_config_usa_las_dos_lineas_de_marco_del_negocio(): void
    {
        $cotizador = Cotizador::desdeConfig();

        $this->assertEqualsWithDelta(298.8, $cotizador->marco(60, 100, 'economico'), 0.001);
        $this->assertEqualsWithDelta(431.6, $cotizador->marco(60, 100, 'semi_lujo'), 0.001);
    }

    public function test_desde_config_cobra_150_por_m2_de_instalacion(): void
    {
        $linea = Cotizador::desdeConfig()->cotizarLinea('espejo', 'cuadrado', 100, 100, 450, instalado: true);

        $this->assertEqualsWithDelta(150.0, $linea['instalacion'], 0.001);
    }

    public function test_desde_config_aplica_el_minimo_de_50_pesos(): void
    {
        $linea = Cotizador::desdeConfig()->cotizarLinea('espejo', 'rectangulo', 10, 10, 450);

        $this->assertEqualsWithDelta(50.0, $linea['total'], 0.001);
        $this->assertTrue($linea['minimo_aplicado']);
    }

    public function test_cambiar_la_configuracion_cambia_el_resultado(): void
    {
        config([
            'precios.instalacion_por_m2' => 200,
            'precios.precio_minimo' => 70,
            'precios.marcos.economico.precio_por_metro' => 100,
        ]);

        $cotizador = Cotizador::desdeConfig();

        $this->assertEqualsWithDelta(332.0, $cotizador->marco(60, 100, 'economico'), 0.001);
        $this->assertEqualsWithDelta(200.0, $cotizador->cotizarLinea('espejo', 'cuadrado', 100, 100, 450, instalado: true)['instalacion'], 0.001);
        $this->assertEqualsWithDelta(70.0, $cotizador->cotizarLinea('espejo', 'rectangulo', 10, 10, 450)['total'], 0.001);
    }

    public function test_cada_linea_de_marco_tiene_nombre_y_precio_por_metro(): void
    {
        $lineas = config('precios.marcos');

        $this->assertSame(['economico', 'semi_lujo'], array_keys($lineas));

        foreach ($lineas as $clave => $linea) {
            $this->assertNotSame('', $linea['nombre'], "Nombre de la línea «{$clave}».");
            $this->assertGreaterThan(0, $linea['precio_por_metro'], "Precio de la línea «{$clave}».");
        }
    }

    public function test_cada_categoria_de_precio_automatico_se_puede_cotizar_con_el_cotizador(): void
    {
        $cotizador = Cotizador::desdeConfig();
        $automaticas = collect(config('catalogo.categorias'))
            ->filter(fn (array $categoria) => ($categoria['precio'] ?? 'manual') === 'automatico');

        $this->assertSame(['espejos', 'marcos', 'policarbonato'], $automaticas->keys()->sort()->values()->all());

        foreach ($automaticas as $slug => $categoria) {
            $conMarco = ($categoria['marco'] ?? 'no') !== 'no';

            $linea = $cotizador->cotizarLinea(
                $categoria['metodo'],
                $categoria['formas'][0],
                100,
                100,
                100,
                instalado: $categoria['instalacion'],
                lineaMarco: $conMarco ? array_key_first(config('precios.marcos')) : null,
            );

            $this->assertGreaterThan(0, $linea['total'], "Categoría «{$slug}».");
        }
    }

    public function test_los_tonos_de_marco_son_natural_blanco_y_negro(): void
    {
        $this->assertSame(['natural', 'blanco', 'negro'], array_keys(config('catalogo.tonos_marco')));
    }
}
