<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\MaterialType;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class QuoteTest extends TestCase
{
    use RefreshDatabase;

    public function test_una_cotizacion_pertenece_a_un_usuario(): void
    {
        $user = User::factory()->create();
        $quote = Quote::factory()->for($user)->create();

        $this->assertTrue($quote->user->is($user));
        $this->assertTrue($user->quotes->contains($quote));
    }

    public function test_el_folio_lleva_el_numero_con_ceros_a_la_izquierda(): void
    {
        $this->assertSame('COT-0012', (new Quote)->forceFill(['id' => 12])->folio());
        $this->assertSame('COT-0001', (new Quote)->forceFill(['id' => 1])->folio());
        $this->assertSame('COT-12345', (new Quote)->forceFill(['id' => 12345])->folio());
    }

    public function test_los_estados_de_una_cotizacion_son_pendiente_respondida_y_cancelada(): void
    {
        $this->assertSame(['pendiente', 'respondida', 'cancelada'], array_keys(Quote::ESTADOS));
    }

    public function test_el_taller_solo_elige_entre_pendiente_y_respondida(): void
    {
        $this->assertSame(['pendiente', 'respondida'], array_keys(Quote::ESTADOS_DE_REVISION));
    }

    public function test_un_tipo_de_material_tiene_muchos_materiales(): void
    {
        $tipo = MaterialType::factory()->create();
        $material = Material::factory()->for($tipo)->create();

        $this->assertTrue($tipo->materials->contains($material));
        $this->assertTrue($material->materialType->is($tipo));
    }

    public function test_una_cotizacion_tiene_materiales_con_sus_medidas(): void
    {
        $quote = Quote::factory()->create();
        $material = Material::factory()->create();

        $quote->materials()->attach($material->id, [
            'width_cm' => 120,
            'height_cm' => 80,
            'quantity' => 2,
        ]);

        $linea = $quote->materials()->first();

        $this->assertSame($material->id, $linea->id);
        $this->assertEquals(120, $linea->pivot->width_cm);
        $this->assertEquals(80, $linea->pivot->height_cm);
        $this->assertEquals(2, $linea->pivot->quantity);
        $this->assertSame(1, $material->quotes()->count());
    }

    public function test_una_cotizacion_tiene_imagenes_polimorficas(): void
    {
        $quote = Quote::factory()->create();

        $image = $quote->images()->create([
            'path' => 'quotes/foto.jpg',
            'original_name' => 'foto.jpg',
        ]);

        $this->assertSame(1, $quote->images()->count());
        $this->assertSame(Quote::class, $image->imageable_type);
        $this->assertSame($quote->id, $image->imageable_id);
    }

    public function test_estado_y_usuario_no_se_asignan_en_masa(): void
    {
        $cliente = User::factory()->create();

        $quote = new Quote([
            'user_id' => $cliente->id,
            'status' => 'aprobada',
            'total' => 1,
            'notes' => 'Ventana de 1 x 1',
        ]);

        $this->assertNull($quote->user_id);
        $this->assertNull($quote->status);
        $this->assertNull($quote->total);
        $this->assertSame('Ventana de 1 x 1', $quote->notes);
    }

    public function test_un_visitante_no_puede_solicitar_cotizacion(): void
    {
        $this->assertTrue(Gate::denies('create', Quote::class));
    }

    public function test_un_usuario_con_sesion_puede_solicitar_cotizacion(): void
    {
        $this->assertTrue(User::factory()->create()->can('create', Quote::class));
    }

    public function test_un_cliente_solo_ve_sus_propias_cotizaciones(): void
    {
        $cliente = User::factory()->create();
        $propia = Quote::factory()->for($cliente)->create();
        $ajena = Quote::factory()->create();

        $this->assertTrue($cliente->can('view', $propia));
        $this->assertFalse($cliente->can('view', $ajena));
    }

    public function test_el_admin_ve_todas_las_cotizaciones(): void
    {
        $admin = User::factory()->admin()->create();

        $this->assertTrue($admin->can('view', Quote::factory()->create()));
    }

    public function test_solo_el_admin_actualiza_cotizaciones(): void
    {
        $cliente = User::factory()->create();
        $propia = Quote::factory()->for($cliente)->create();

        $this->assertFalse($cliente->can('update', $propia));
        $this->assertTrue(User::factory()->admin()->create()->can('update', $propia));
    }

    public function test_el_cliente_solo_borra_sus_cotizaciones_pendientes(): void
    {
        $cliente = User::factory()->create();
        $pendiente = Quote::factory()->for($cliente)->create(['status' => 'pendiente']);
        $respondida = Quote::factory()->for($cliente)->create(['status' => 'respondida']);
        $ajena = Quote::factory()->create();

        $this->assertTrue($cliente->can('delete', $pendiente));
        $this->assertFalse($cliente->can('delete', $respondida));
        $this->assertFalse($cliente->can('delete', $ajena));
    }

    public function test_el_admin_no_puede_revisar_una_cotizacion_cancelada(): void
    {
        $admin = User::factory()->admin()->create();
        $cancelada = Quote::factory()->cancelada()->create();

        $this->assertTrue($cancelada->trashed());
        $this->assertFalse($admin->can('update', $cancelada));
        $this->assertTrue($admin->can('view', $cancelada));
    }

    public function test_la_base_impide_borrar_un_usuario_con_cotizaciones(): void
    {
        $user = User::factory()->create();
        $quote = Quote::factory()->for($user)->create();

        try {
            $user->delete();
            $this->fail('La base debía rechazar el borrado del usuario.');
        } catch (QueryException) {
            // Es lo esperado: la llave foránea protege las cotizaciones.
        }

        $this->assertNotNull($user->fresh());
        $this->assertNotNull($quote->fresh());
    }
}
