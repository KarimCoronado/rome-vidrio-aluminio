<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\Quote;
use App\Models\QuoteLine;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuoteLineModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_las_lineas_de_una_cotizacion_incluyen_las_que_no_tienen_material(): void
    {
        $quote = Quote::factory()->create();
        $material = Material::factory()->create();

        $conMaterial = QuoteLine::factory()->for($quote)->create(['material_id' => $material->id, 'category' => 'espejos', 'width_cm' => 100, 'height_cm' => 80]);
        $sinMaterial = QuoteLine::factory()->for($quote)->create(['category' => 'ventanas']);

        $this->assertSame([$conMaterial->id, $sinMaterial->id], $quote->lines()->pluck('id')->all());
    }

    public function test_la_relacion_de_materiales_solo_trae_las_lineas_con_material(): void
    {
        $quote = Quote::factory()->create();
        $material = Material::factory()->create();

        QuoteLine::factory()->for($quote)->create(['material_id' => $material->id, 'width_cm' => 100, 'height_cm' => 80]);
        QuoteLine::factory()->for($quote)->create(['category' => 'canceles-de-bano']);

        $this->assertSame(2, $quote->lines()->count());
        $this->assertSame(1, $quote->materials()->count());
    }

    public function test_una_linea_sin_material_ni_medidas_se_puede_guardar(): void
    {
        $linea = QuoteLine::factory()->create(['category' => 'mosquiteros', 'notes' => 'Ventana de la recámara']);

        $linea = $linea->fresh();

        $this->assertNull($linea->material_id);
        $this->assertNull($linea->width_cm);
        $this->assertNull($linea->height_cm);
        $this->assertSame('rectangulo', $linea->shape);
        $this->assertSame(1, $linea->quantity);
    }

    public function test_la_linea_guarda_la_linea_de_marco_elegida(): void
    {
        $linea = QuoteLine::factory()->create(['category' => 'marcos', 'frame_line' => 'semi_lujo', 'frame_tone' => 'negro']);

        $this->assertSame('semi_lujo', $linea->fresh()->frame_line);
    }

    public function test_al_borrar_definitivamente_una_cotizacion_se_borran_sus_lineas(): void
    {
        $quote = Quote::factory()->create();
        QuoteLine::factory()->count(2)->for($quote)->create();
        $otra = QuoteLine::factory()->create();

        $quote->forceDelete();

        $this->assertSame(0, QuoteLine::where('quote_id', $quote->id)->count());
        $this->assertNotNull($otra->fresh());
    }

    public function test_al_cancelar_una_cotizacion_sus_lineas_se_conservan(): void
    {
        $quote = Quote::factory()->create();
        QuoteLine::factory()->count(2)->for($quote)->create();

        $quote->cancelar();

        $this->assertSame(2, QuoteLine::where('quote_id', $quote->id)->count());
        $this->assertSame(2, Quote::withTrashed()->findOrFail($quote->id)->lines()->count());
    }

    public function test_el_material_de_una_linea_no_se_puede_eliminar_definitivamente(): void
    {
        $material = Material::factory()->create();
        QuoteLine::factory()->create(['material_id' => $material->id, 'width_cm' => 50, 'height_cm' => 50]);

        try {
            $material->forceDelete();
            $this->fail('La base debía rechazar el borrado del material.');
        } catch (QueryException) {
            // Es lo esperado: la llave foránea protege el historial de cotizaciones.
        }

        $this->assertNotNull(Material::find($material->id));
    }

    public function test_una_linea_conserva_su_material_aunque_lo_den_de_baja(): void
    {
        $material = Material::factory()->create(['name' => 'Espejo luna']);
        $linea = QuoteLine::factory()->create(['material_id' => $material->id, 'material_name' => 'Espejo luna 4 mm', 'width_cm' => 50, 'height_cm' => 50]);

        $material->delete();

        $linea = QuoteLine::with('material')->find($linea->id);

        $this->assertTrue($linea->material->is($material));
        $this->assertSame('Espejo luna 4 mm', $linea->material_name);
    }

    public function test_la_linea_no_acepta_en_masa_la_cotizacion_a_la_que_pertenece(): void
    {
        $ajena = Quote::factory()->create();

        $linea = new QuoteLine(['quote_id' => $ajena->id, 'category' => 'espejos']);

        $this->assertNull($linea->quote_id);
        $this->assertSame('espejos', $linea->category);
    }

    public function test_el_precio_por_pieza_es_el_confirmado_y_si_no_el_sugerido(): void
    {
        $sugerido = new QuoteLine(['auto_price' => 390]);
        $confirmado = new QuoteLine(['auto_price' => 390, 'confirmed_price' => 420.5]);
        $sinPrecio = new QuoteLine;

        $this->assertEquals(390, $sugerido->precioUnitario());
        $this->assertEquals(420.5, $confirmado->precioUnitario());
        $this->assertNull($sinPrecio->precioUnitario());
    }

    public function test_una_linea_tiene_precio_solo_si_hay_sugerido_o_confirmado(): void
    {
        $this->assertTrue((new QuoteLine(['auto_price' => 50]))->tienePrecio());
        $this->assertTrue((new QuoteLine(['confirmed_price' => 80]))->tienePrecio());
        $this->assertFalse((new QuoteLine)->tienePrecio());
    }

    public function test_cargar_las_lineas_de_varias_cotizaciones_no_hace_una_consulta_por_cotizacion(): void
    {
        Quote::factory()->count(3)->create()->each(fn (Quote $quote) => QuoteLine::factory()->count(2)->for($quote)->create());

        // Con preventLazyLoading activo, leer "lines" sin cargarlas antes lanzaría una excepción.
        $quotes = Quote::with('lines')->get();

        $this->assertSame([2, 2, 2], $quotes->map(fn (Quote $quote) => $quote->lines->count())->all());
    }
}
