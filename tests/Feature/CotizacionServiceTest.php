<?php

namespace Tests\Feature;

use App\Models\Quote;
use App\Models\User;
use App\Services\CotizacionService;
use App\Services\Cotizador;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\ConCatalogoDePrueba;
use Tests\TestCase;

class CotizacionServiceTest extends TestCase
{
    use ConCatalogoDePrueba;
    use RefreshDatabase;

    private User $cliente;

    protected function setUp(): void
    {
        parent::setUp();

        $this->crearCatalogoDePrueba();
        $this->cliente = User::factory()->create();
    }

    private function crear(array $lineas, ?string $notas = null): Quote
    {
        return app(CotizacionService::class)->crear($this->cliente, ['notes' => $notas, 'lines' => $lineas]);
    }

    public function test_el_cotizador_se_resuelve_con_las_reglas_de_la_configuracion(): void
    {
        config(['precios.precio_minimo' => 70]);

        $linea = app(Cotizador::class)->cotizarLinea('espejo', 'rectangulo', 10, 10, 450);

        $this->assertEqualsWithDelta(70.0, $linea['total'], 0.001);
    }

    public function test_crea_la_cotizacion_pendiente_a_nombre_del_cliente(): void
    {
        $quote = $this->crear([$this->lineaDeEspejo()], 'Para la sala');

        $quote = $quote->fresh();

        $this->assertTrue($quote->user->is($this->cliente));
        $this->assertSame('pendiente', $quote->status);
        $this->assertSame('Para la sala', $quote->notes);
        $this->assertNull($quote->response);
        $this->assertSame(1, $quote->lines()->count());
    }

    public function test_un_espejo_cuesta_su_area_por_el_precio_por_m2(): void
    {
        $quote = $this->crear([$this->lineaDeEspejo(['quantity' => 3])]);

        $linea = $quote->lines()->first();

        $this->assertEquals(450.0, $linea->auto_price);
        $this->assertEquals(1350.0, $linea->subtotal);
        $this->assertEquals(1350.0, $quote->fresh()->total);
        $this->assertSame('espejo', $linea->calculation_method);
    }

    public function test_el_espejo_con_marco_e_instalacion_suma_las_tres_partes(): void
    {
        // Cristal 450 + instalación 150 + marco (perímetro 400 cm + 12 cm = 4.12 m × $90) 370.80.
        $quote = $this->crear([$this->lineaDeEspejo([
            'installed' => '1', 'frame_line' => 'economico', 'frame_tone' => 'negro', 'quantity' => 2,
        ])]);

        $linea = $quote->lines()->first();

        $this->assertEquals(970.8, $linea->auto_price);
        $this->assertEquals(1941.6, $linea->subtotal);
        $this->assertSame('economico', $linea->frame_line);
        $this->assertSame('negro', $linea->frame_tone);
        $this->assertTrue($linea->installed);
    }

    public function test_el_marco_lleva_doble_cristal_y_el_marco_por_metro(): void
    {
        // Doble cristal: 0.6 m² × (300 × 2) = 360, más el marco de 60 × 100: 298.80.
        $quote = $this->crear([$this->lineaDeMarco()]);

        $this->assertEquals(658.8, $quote->lines()->first()->auto_price);
    }

    public function test_el_policarbonato_cuesta_area_por_precio_y_la_instalacion_se_suma_una_vez(): void
    {
        // 2 m² × $400 = 800, más 2 m² × $150 de instalación = 300.
        $quote = $this->crear([$this->lineaDePolicarbonato(['shape' => 'rectangulo', 'width_cm' => 100, 'height_cm' => 200, 'installed' => '1'])]);

        $this->assertEquals(1100.0, $quote->lines()->first()->auto_price);
    }

    public function test_cuadrado_y_circulo_guardan_la_misma_medida_como_ancho_y_alto(): void
    {
        $quote = $this->crear([$this->lineaDeEspejo(['shape' => 'circulo', 'width_cm' => 80, 'height_cm' => null])]);

        $linea = $quote->lines()->first();

        $this->assertEquals(80, $linea->width_cm);
        $this->assertEquals(80, $linea->height_cm);
        // 0.64 m² × $450 = 288.
        $this->assertEquals(288.0, $linea->auto_price);
    }

    public function test_una_pieza_chica_se_cobra_al_minimo_de_50_pesos(): void
    {
        $quote = $this->crear([$this->lineaDeEspejo(['width_cm' => 10, 'height_cm' => 10])]);

        $this->assertEquals(50.0, $quote->lines()->first()->auto_price);
        $this->assertEquals(50.0, $quote->fresh()->total);
    }

    public function test_la_linea_guarda_una_copia_de_lo_cotizado(): void
    {
        $quote = $this->crear([$this->lineaDeMarco()]);

        $this->espejo->update(['price' => 9999]);
        $this->vidrio->update(['name' => 'Vidrio renombrado', 'price' => 9999]);

        $linea = $quote->fresh()->lines()->first();

        $this->assertSame('Vidrio claro 6 mm Transparente', $linea->material_name);
        $this->assertEquals(300.0, $linea->unit_price);
        $this->assertSame('m²', $linea->price_unit);
        $this->assertSame('marco_doble_cristal', $linea->calculation_method);
        $this->assertSame('marcos', $linea->category);
        $this->assertSame($this->vidrio->id, $linea->material_id);
    }

    public function test_el_total_es_la_suma_de_los_subtotales_de_todas_las_lineas(): void
    {
        $quote = $this->crear([
            $this->lineaDeEspejo(['quantity' => 2]),
            $this->lineaDeMarco(),
            $this->lineaDePolicarbonato(),
        ]);

        // 2 piezas de espejo (900) + el marco (658.80) + el círculo, que se cobra por su rectángulo de 50 × 50 cm: 0.25 m² × 400 = 100.
        $this->assertSame(3, $quote->lines()->count());
        $this->assertEquals(1658.8, $quote->fresh()->total);
    }

    public function test_un_producto_con_asesor_se_guarda_sin_material_ni_precio(): void
    {
        $quote = $this->crear([$this->lineaConAsesor(['width_cm' => 120, 'height_cm' => 150, 'shape' => 'media_luna', 'material_id' => $this->espejo->id])]);

        $linea = $quote->lines()->first();

        $this->assertNull($linea->material_id);
        $this->assertNull($linea->auto_price);
        $this->assertNull($linea->subtotal);
        $this->assertSame('manual', $linea->calculation_method);
        $this->assertEquals(120, $linea->width_cm);
        $this->assertEquals(150, $linea->height_cm);
        $this->assertSame('Mosquitero para ventana corrediza, color negro.', $linea->notes);
        $this->assertFalse($linea->installed);
    }

    public function test_un_producto_con_asesor_puede_ir_sin_medidas(): void
    {
        $linea = $this->crear([$this->lineaConAsesor()])->lines()->first();

        $this->assertNull($linea->width_cm);
        $this->assertNull($linea->height_cm);
    }

    public function test_si_una_linea_necesita_precio_del_taller_el_total_queda_sin_definir(): void
    {
        $quote = $this->crear([$this->lineaDeEspejo(), $this->lineaConAsesor()]);

        $this->assertNull($quote->fresh()->total);
        $this->assertEquals(450.0, $quote->lines()->first()->auto_price);
    }

    public function test_los_precios_que_vengan_con_la_linea_se_ignoran(): void
    {
        $quote = $this->crear([$this->lineaDeEspejo([
            'auto_price' => 1, 'confirmed_price' => 1, 'unit_price' => 1, 'subtotal' => 1, 'total' => 1, 'material_name' => 'Gratis',
        ])]);

        $linea = $quote->lines()->first();

        $this->assertEquals(450.0, $linea->auto_price);
        $this->assertNull($linea->confirmed_price);
        $this->assertEquals(450.0, $linea->unit_price);
        $this->assertSame('Espejo luna 4 mm', $linea->material_name);
    }

    public function test_los_espacios_de_las_notas_se_recortan_y_una_nota_vacia_queda_en_null(): void
    {
        $quote = $this->crear([$this->lineaDeEspejo(['notes' => '   '])], '  Entregar en planta alta  ');

        $this->assertSame('Entregar en planta alta', $quote->notes);
        $this->assertNull($quote->lines()->first()->notes);
    }

    public function test_si_un_material_deja_de_estar_disponible_no_se_guarda_nada(): void
    {
        $this->espejo->update(['is_active' => false]);

        try {
            $this->crear([$this->lineaDeEspejo()]);
            $this->fail('Debía rechazar el material que ya no está disponible.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('lines', $e->errors());
        }

        $this->assertSame(0, Quote::count());
    }

    public function test_las_lineas_se_guardan_en_el_orden_en_que_se_capturaron(): void
    {
        $quote = $this->crear([$this->lineaDePolicarbonato(), $this->lineaDeEspejo(), $this->lineaConAsesor()]);

        $this->assertSame(['policarbonato', 'espejos', 'mosquiteros'], $quote->lines()->pluck('category')->all());
    }
}
