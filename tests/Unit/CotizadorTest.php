<?php

namespace Tests\Unit;

use App\Services\Cotizador;
use PHPUnit\Framework\TestCase;

/**
 * Los valores esperados de la pieza de 60 × 100 cm salen de la fila de ejemplo de la tabla
 * de presupuestos del taller (Claro 3mm a $300/m², Luna 3mm a $450/m²).
 */
class CotizadorTest extends TestCase
{
    private Cotizador $cotizador;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cotizador = new Cotizador(
            instalacionPorM2: 150.0,
            marcoPorMetro: 90.0,
            sobranteMarcoPorLadoCm: 3.0,
        );
    }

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

    public function test_marco_suma_3_cm_por_lado_al_perimetro(): void
    {
        // (2×60 + 2×100 + 12) cm = 3.32 m × $90
        $this->assertEqualsWithDelta(298.8, $this->cotizador->marco(60, 100), 0.001);
    }

    public function test_espejo_con_marco_es_cristal_mas_marco(): void
    {
        $this->assertEqualsWithDelta(568.8, $this->cotizador->espejoConMarco(60, 100, 450), 0.001);
    }

    public function test_marco_con_doble_cristal_duplica_el_area_del_cristal(): void
    {
        $this->assertEqualsWithDelta(658.8, $this->cotizador->marcoDobleCristal(60, 100, 300), 0.001);
    }
}
