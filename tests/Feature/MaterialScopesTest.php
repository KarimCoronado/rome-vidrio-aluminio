<?php

namespace Tests\Feature;

use App\Models\Material;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaterialScopesTest extends TestCase
{
    use RefreshDatabase;

    public function test_cotizables_solo_incluye_materiales_disponibles_con_precio_por_m2(): void
    {
        $valido = Material::factory()->create(['is_active' => true, 'price' => 300, 'price_unit' => 'm²']);

        Material::factory()->create(['is_active' => false, 'price' => 300, 'price_unit' => 'm²']);
        Material::factory()->create(['is_active' => true, 'price' => null, 'price_unit' => null]);
        Material::factory()->create(['is_active' => true, 'price' => 90, 'price_unit' => 'ml']);

        $eliminado = Material::factory()->create(['is_active' => true, 'price' => 300, 'price_unit' => 'm²']);
        $eliminado->delete();

        $this->assertSame([$valido->id], Material::cotizables()->pluck('id')->all());
    }

    public function test_disponibles_excluye_los_inactivos_y_los_eliminados(): void
    {
        $activo = Material::factory()->create(['is_active' => true]);
        Material::factory()->create(['is_active' => false]);
        Material::factory()->create(['is_active' => true])->delete();

        $this->assertSame([$activo->id], Material::disponibles()->pluck('id')->all());
    }
}
