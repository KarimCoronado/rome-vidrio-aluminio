<?php

namespace Tests\Unit;

use App\Services\Cotizador;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Los valores esperados de la pieza de 60 × 100 cm salen de la fila de ejemplo de la tabla
 * de presupuestos del taller (Claro 3mm a $300/m², Luna 3mm a $450/m²).
 * Marcos: económico $90 por metro lineal y semi de lujo $130; siempre perímetro + 12 cm.
 * Precio mínimo: ninguna línea baja de $50.
 */
class CotizadorTest extends TestCase
{
    private Cotizador $cotizador;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cotizador = new Cotizador(
            instalacionPorM2: 150.0,
            preciosMarcoPorMetro: ['economico' => 90.0, 'semi_lujo' => 130.0],
            sobranteMarcoPorLadoCm: 3.0,
            precioMinimo: 50.0,
        );
    }

    // ---------------------------------------------------------------- piezas sueltas

    public function test_calcula_el_area_en_metros_cuadrados(): void
    {
        $this->assertEqualsWithDelta(0.6, $this->cotizador->areaM2(60, 100), 0.0001);
    }

    public function test_cristal_es_area_por_precio_por_m2(): void
    {
        $this->assertEqualsWithDelta(180.0, $this->cotizador->cristal(60, 100, 300), 0.001);
    }

    public function test_cristal_instalado_suma_el_recargo_por_m2(): void
    {
        $this->assertEqualsWithDelta(270.0, $this->cotizador->cristalInstalado(60, 100, 300), 0.001);
    }

    public function test_el_recargo_de_instalacion_es_el_mismo_para_cualquier_cristal(): void
    {
        // 1 m² a $500 y a $900: la diferencia entre instalado y sin instalar siempre es $150.
        foreach ([500.0, 900.0] as $precio) {
            $diferencia = $this->cotizador->cristalInstalado(100, 100, $precio)
                - $this->cotizador->cristal(100, 100, $precio);

            $this->assertEqualsWithDelta(150.0, $diferencia, 0.001);
        }
    }

    // ---------------------------------------------------------------- marco

    public function test_marco_economico_suma_3_cm_por_lado_al_perimetro(): void
    {
        // (2×60 + 2×100 + 12) cm = 3.32 m × $90
        $this->assertEqualsWithDelta(298.8, $this->cotizador->marco(60, 100, 'economico'), 0.001);
    }

    public function test_marco_semi_de_lujo_usa_su_propio_precio_por_metro(): void
    {
        // 3.32 m × $130
        $this->assertEqualsWithDelta(431.6, $this->cotizador->marco(60, 100, 'semi_lujo'), 0.001);
    }

    public function test_el_sobrante_de_12_cm_se_cobra_tambien_en_piezas_chicas(): void
    {
        // 10 × 10 cm: (20 + 20 + 12) cm = 0.52 m
        $this->assertEqualsWithDelta(46.8, $this->cotizador->marco(10, 10, 'economico'), 0.001);
        $this->assertEqualsWithDelta(67.6, $this->cotizador->marco(10, 10, 'semi_lujo'), 0.001);
    }

    public function test_una_linea_de_marco_que_no_existe_se_rechaza(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->cotizador->marco(60, 100, 'dorado');
    }

    // ---------------------------------------------------------------- línea de cotización: espejo

    public function test_espejo_sin_marco_ni_instalacion_es_solo_el_cristal(): void
    {
        $linea = $this->cotizador->cotizarLinea('espejo', 'rectangulo', 60, 100, 450);

        $this->assertEqualsWithDelta(270.0, $linea['cristal'], 0.001);
        $this->assertEqualsWithDelta(0.0, $linea['instalacion'], 0.001);
        $this->assertEqualsWithDelta(0.0, $linea['marco'], 0.001);
        $this->assertEqualsWithDelta(270.0, $linea['calculado'], 0.001);
        $this->assertEqualsWithDelta(270.0, $linea['total'], 0.001);
        $this->assertFalse($linea['minimo_aplicado']);
    }

    public function test_espejo_instalado_suma_150_por_m2(): void
    {
        $linea = $this->cotizador->cotizarLinea('espejo', 'rectangulo', 60, 100, 450, instalado: true);

        $this->assertEqualsWithDelta(90.0, $linea['instalacion'], 0.001);
        $this->assertEqualsWithDelta(360.0, $linea['total'], 0.001);
    }

    public function test_espejo_con_marco_economico_es_cristal_mas_marco(): void
    {
        $linea = $this->cotizador->cotizarLinea('espejo', 'rectangulo', 60, 100, 450, lineaMarco: 'economico');

        $this->assertEqualsWithDelta(298.8, $linea['marco'], 0.001);
        $this->assertEqualsWithDelta(568.8, $linea['total'], 0.001);
    }

    public function test_espejo_con_marco_semi_de_lujo_cuesta_mas_que_con_el_economico(): void
    {
        $linea = $this->cotizador->cotizarLinea('espejo', 'rectangulo', 60, 100, 450, lineaMarco: 'semi_lujo');

        $this->assertEqualsWithDelta(431.6, $linea['marco'], 0.001);
        $this->assertEqualsWithDelta(701.6, $linea['total'], 0.001);
    }

    public function test_espejo_con_marco_e_instalacion_suma_las_tres_partes(): void
    {
        $linea = $this->cotizador->cotizarLinea('espejo', 'rectangulo', 60, 100, 450, instalado: true, lineaMarco: 'economico');

        // cristal 270 + instalación 90 + marco 298.8
        $this->assertEqualsWithDelta(658.8, $linea['total'], 0.001);
    }

    // ---------------------------------------------------------------- línea de cotización: marco con doble cristal

    public function test_marco_con_doble_cristal_duplica_el_area_del_cristal(): void
    {
        $linea = $this->cotizador->cotizarLinea('marco_doble_cristal', 'rectangulo', 60, 100, 300, lineaMarco: 'economico');

        $this->assertEqualsWithDelta(360.0, $linea['cristal'], 0.001);
        $this->assertEqualsWithDelta(298.8, $linea['marco'], 0.001);
        $this->assertEqualsWithDelta(658.8, $linea['total'], 0.001);
    }

    public function test_marco_con_doble_cristal_semi_de_lujo(): void
    {
        $linea = $this->cotizador->cotizarLinea('marco_doble_cristal', 'rectangulo', 60, 100, 300, lineaMarco: 'semi_lujo');

        $this->assertEqualsWithDelta(791.6, $linea['total'], 0.001);
    }

    public function test_la_instalacion_se_cobra_una_sola_vez_aunque_el_marco_lleve_doble_cristal(): void
    {
        $linea = $this->cotizador->cotizarLinea('marco_doble_cristal', 'rectangulo', 60, 100, 300, instalado: true, lineaMarco: 'economico');

        $this->assertEqualsWithDelta(90.0, $linea['instalacion'], 0.001);
        $this->assertEqualsWithDelta(748.8, $linea['total'], 0.001);
    }

    public function test_un_marco_con_doble_cristal_exige_elegir_la_linea_de_marco(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->cotizador->cotizarLinea('marco_doble_cristal', 'rectangulo', 60, 100, 300);
    }

    // ---------------------------------------------------------------- línea de cotización: policarbonato

    public function test_policarbonato_es_area_por_precio_por_m2(): void
    {
        // 100 × 200 cm = 2 m² a $400.
        $linea = $this->cotizador->cotizarLinea('policarbonato', 'rectangulo', 100, 200, 400);

        $this->assertEqualsWithDelta(800.0, $linea['cristal'], 0.001);
        $this->assertEqualsWithDelta(0.0, $linea['marco'], 0.001);
        $this->assertEqualsWithDelta(800.0, $linea['total'], 0.001);
    }

    public function test_policarbonato_instalado_suma_150_por_m2(): void
    {
        $linea = $this->cotizador->cotizarLinea('policarbonato', 'rectangulo', 100, 200, 400, instalado: true);

        $this->assertEqualsWithDelta(300.0, $linea['instalacion'], 0.001);
        $this->assertEqualsWithDelta(1100.0, $linea['total'], 0.001);
    }

    public function test_policarbonato_acepta_las_cuatro_formas_y_se_cobra_por_su_rectangulo(): void
    {
        $casos = [
            ['cuadrado', 100, 999, 400.0],
            ['rectangulo', 100, 50, 200.0],
            ['media_luna', 100, 50, 200.0],
            ['circulo', 100, 999, 400.0],
        ];

        foreach ($casos as [$forma, $ancho, $alto, $esperado]) {
            $linea = $this->cotizador->cotizarLinea('policarbonato', $forma, $ancho, $alto, 400);

            $this->assertEqualsWithDelta($esperado, $linea['total'], 0.001, "Forma {$forma}.");
        }
    }

    public function test_el_policarbonato_no_lleva_marco(): void
    {
        // Sin marco sí se puede cotizar...
        $sinMarco = $this->cotizador->cotizarLinea('policarbonato', 'rectangulo', 100, 200, 400);
        $this->assertEqualsWithDelta(800.0, $sinMarco['total'], 0.001);

        // ...con marco no.
        $this->expectException(InvalidArgumentException::class);

        $this->cotizador->cotizarLinea('policarbonato', 'rectangulo', 100, 200, 400, lineaMarco: 'economico');
    }

    public function test_una_pieza_chica_de_policarbonato_tambien_se_sube_a_50_pesos(): void
    {
        // 10 × 10 cm a $400/m² = $4.00.
        $linea = $this->cotizador->cotizarLinea('policarbonato', 'rectangulo', 10, 10, 400);

        $this->assertEqualsWithDelta(4.0, $linea['calculado'], 0.001);
        $this->assertEqualsWithDelta(50.0, $linea['total'], 0.001);
        $this->assertTrue($linea['minimo_aplicado']);
    }

    // ---------------------------------------------------------------- formas

    public function test_el_circulo_se_captura_con_una_sola_medida_y_se_cobra_por_su_rectangulo(): void
    {
        $linea = $this->cotizador->cotizarLinea('espejo', 'circulo', 50, 999, 450);

        // El alto capturado se ignora: diámetro 50 → rectángulo de 50 × 50 = 0.25 m².
        $this->assertEqualsWithDelta(50.0, $linea['alto_cm'], 0.001);
        $this->assertEqualsWithDelta(0.25, $linea['area_m2'], 0.0001);
        $this->assertEqualsWithDelta(112.5, $linea['total'], 0.001);
    }

    public function test_el_cuadrado_se_captura_con_una_sola_medida(): void
    {
        $linea = $this->cotizador->cotizarLinea('espejo', 'cuadrado', 80, 5, 450);

        $this->assertEqualsWithDelta(80.0, $linea['alto_cm'], 0.001);
        $this->assertEqualsWithDelta(288.0, $linea['total'], 0.001);
    }

    public function test_la_media_luna_se_cobra_por_el_rectangulo_que_la_contiene(): void
    {
        $mediaLuna = $this->cotizador->cotizarLinea('espejo', 'media_luna', 100, 50, 450);
        $rectangulo = $this->cotizador->cotizarLinea('espejo', 'rectangulo', 100, 50, 450);

        $this->assertEqualsWithDelta($rectangulo['total'], $mediaLuna['total'], 0.001);
        $this->assertEqualsWithDelta(225.0, $mediaLuna['total'], 0.001);
    }

    #[DataProvider('formasCurvas')]
    public function test_los_marcos_solo_van_en_superficies_rectas(string $forma): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->cotizador->cotizarLinea('espejo', $forma, 60, 100, 450, lineaMarco: 'economico');
    }

    /** @return array<string, array{string}> */
    public static function formasCurvas(): array
    {
        return ['círculo' => ['circulo'], 'media luna' => ['media_luna']];
    }

    // ---------------------------------------------------------------- validaciones

    public function test_rechaza_un_metodo_de_calculo_desconocido(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->cotizador->cotizarLinea('manual', 'rectangulo', 60, 100, 450);
    }

    public function test_rechaza_una_forma_desconocida(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->cotizador->cotizarLinea('espejo', 'triangulo', 60, 100, 450);
    }

    /** @return array<string, array{float, float, float}> */
    public static function datosInvalidos(): array
    {
        return [
            'ancho en cero' => [0, 100, 450],
            'alto en cero' => [60, 0, 450],
            'ancho negativo' => [-60, 100, 450],
            'alto negativo' => [60, -100, 450],
            'precio negativo' => [60, 100, -1],
        ];
    }

    #[DataProvider('datosInvalidos')]
    public function test_rechaza_medidas_no_positivas_y_precios_negativos(float $ancho, float $alto, float $precio): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->cotizador->cotizarLinea('espejo', 'rectangulo', $ancho, $alto, $precio);
    }

    // ---------------------------------------------------------------- precio mínimo de $50

    public function test_una_pieza_chica_se_sube_a_50_pesos(): void
    {
        // 10 × 10 cm de espejo a $450/m² = $4.50 de cristal.
        $linea = $this->cotizador->cotizarLinea('espejo', 'rectangulo', 10, 10, 450);

        $this->assertEqualsWithDelta(4.5, $linea['calculado'], 0.001);
        $this->assertEqualsWithDelta(50.0, $linea['total'], 0.001);
        $this->assertTrue($linea['minimo_aplicado']);
    }

    public function test_el_minimo_cuenta_con_todo_lo_de_la_linea_no_solo_con_el_cristal(): void
    {
        // 10 × 10 con instalación: 4.50 + 1.50 = $6.00 → se sube a $50.
        $instalado = $this->cotizador->cotizarLinea('espejo', 'rectangulo', 10, 10, 450, instalado: true);
        $this->assertEqualsWithDelta(50.0, $instalado['total'], 0.001);

        // 10 × 10 con marco económico: 4.50 + 46.80 = $51.30 → ya pasa de $50 y se cobra lo real.
        $conMarco = $this->cotizador->cotizarLinea('espejo', 'rectangulo', 10, 10, 450, lineaMarco: 'economico');
        $this->assertEqualsWithDelta(51.3, $conMarco['total'], 0.001);
        $this->assertFalse($conMarco['minimo_aplicado']);
    }

    public function test_justo_en_50_pesos_no_cambia_nada(): void
    {
        // 1 m² a $50.
        $linea = $this->cotizador->cotizarLinea('espejo', 'cuadrado', 100, 100, 50);

        $this->assertEqualsWithDelta(50.0, $linea['calculado'], 0.001);
        $this->assertEqualsWithDelta(50.0, $linea['total'], 0.001);
        $this->assertFalse($linea['minimo_aplicado']);
    }

    public function test_arriba_de_50_pesos_se_cobra_el_precio_real(): void
    {
        // 1 m² a $50.01: un centavo arriba del mínimo.
        $linea = $this->cotizador->cotizarLinea('espejo', 'cuadrado', 100, 100, 50.01);

        $this->assertEqualsWithDelta(50.01, $linea['total'], 0.001);
        $this->assertFalse($linea['minimo_aplicado']);
    }

    public function test_el_minimo_es_configurable(): void
    {
        $cotizador = new Cotizador(
            instalacionPorM2: 150.0,
            preciosMarcoPorMetro: ['economico' => 90.0],
            sobranteMarcoPorLadoCm: 3.0,
            precioMinimo: 80.0,
        );

        $linea = $cotizador->cotizarLinea('espejo', 'rectangulo', 10, 10, 450);

        $this->assertEqualsWithDelta(80.0, $linea['total'], 0.001);
    }

    // ---------------------------------------------------------------- subtotal y total

    public function test_subtotal_es_precio_unitario_por_cantidad(): void
    {
        $this->assertEqualsWithDelta(1137.6, $this->cotizador->subtotal(568.8, 2), 0.001);
    }

    public function test_subtotal_redondea_en_centavos(): void
    {
        $this->assertEqualsWithDelta(99.99, $this->cotizador->subtotal(33.33, 3), 0.001);
    }

    public function test_varias_piezas_minimas_suman_50_pesos_cada_una(): void
    {
        $unitario = $this->cotizador->cotizarLinea('espejo', 'rectangulo', 10, 10, 450)['total'];

        $this->assertEqualsWithDelta(150.0, $this->cotizador->subtotal($unitario, 3), 0.001);
    }

    public function test_total_suma_los_subtotales_sin_errores_de_decimales(): void
    {
        // Los montos vienen de la base de datos como texto con 2 decimales.
        $this->assertEqualsWithDelta(300.3, $this->cotizador->total(['100.10', '200.20']), 0.0001);
        $this->assertEqualsWithDelta(0.3, $this->cotizador->total([0.1, 0.2]), 0.0001);
    }

    public function test_el_total_de_una_cotizacion_sin_lineas_es_cero(): void
    {
        $this->assertEqualsWithDelta(0.0, $this->cotizador->total([]), 0.0001);
    }

    public function test_el_total_de_una_cotizacion_nunca_baja_de_50_si_tiene_lineas(): void
    {
        $linea = $this->cotizador->cotizarLinea('espejo', 'rectangulo', 10, 10, 450)['total'];

        $this->assertGreaterThanOrEqual(50.0, $this->cotizador->total([$this->cotizador->subtotal($linea, 1)]));
    }
}
