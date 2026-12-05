<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\Quote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class QuoteLineTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_tabla_de_lineas_tiene_las_columnas_del_historico(): void
    {
        $this->assertTrue(Schema::hasColumns('material_quote', Quote::LINEA_COLUMNAS));
    }

    public function test_una_linea_nueva_tiene_valores_por_defecto(): void
    {
        $quote = Quote::factory()->create();
        $material = Material::factory()->create();

        $quote->materials()->attach($material->id, ['width_cm' => 50, 'height_cm' => 70]);

        $linea = $quote->materials()->first()->pivot;

        $this->assertSame('rectangulo', $linea->shape);
        $this->assertSame('manual', $linea->calculation_method);
        $this->assertFalse((bool) $linea->installed);
        $this->assertNull($linea->confirmed_price);
        $this->assertEquals(1, $linea->quantity);
    }

    public function test_la_linea_conserva_lo_cotizado_aunque_el_material_cambie(): void
    {
        $quote = Quote::factory()->create();
        $material = Material::factory()->create([
            'name' => 'Vidrio claro',
            'price' => 300,
            'price_unit' => 'm²',
        ]);

        $quote->materials()->attach($material->id, [
            'width_cm' => 100,
            'height_cm' => 100,
            'quantity' => 2,
            'category' => 'espejos',
            'shape' => 'rectangulo',
            'frame_tone' => 'oscuro',
            'installed' => true,
            'material_name' => 'Vidrio claro 6 mm Transparente',
            'unit_price' => 300,
            'price_unit' => 'm²',
            'calculation_method' => 'espejo_con_marco',
            'auto_price' => 390,
            'confirmed_price' => 400,
            'subtotal' => 800,
        ]);

        $material->update(['name' => 'Vidrio renombrado', 'price' => 999]);

        $linea = $quote->fresh()->materials()->first()->pivot;

        $this->assertSame('Vidrio claro 6 mm Transparente', $linea->material_name);
        $this->assertEquals(300, $linea->unit_price);
        $this->assertEquals(390, $linea->auto_price);
        $this->assertEquals(400, $linea->confirmed_price);
        $this->assertEquals(800, $linea->subtotal);
        $this->assertSame('oscuro', $linea->frame_tone);
        $this->assertTrue((bool) $linea->installed);
    }
}
