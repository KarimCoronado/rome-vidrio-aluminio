<?php

namespace Tests\Feature;

use App\Models\Material;
use Database\Seeders\MaterialSeeder;
use Database\Seeders\MaterialTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaterialSeederTest extends TestCase
{
    use RefreshDatabase;

    private function sembrar(): void
    {
        $this->seed([MaterialTypeSeeder::class, MaterialSeeder::class]);
    }

    public function test_carga_los_precios_del_excel_del_taller(): void
    {
        $this->sembrar();

        $esperados = [
            ['Vidrio claro', 3, 300],
            ['Vidrio claro', 6, 500],
            ['Vidrio templado', 6, 1160],
            ['Vidrio filtrasol', 6, 600],
            ['Espejo luna', 3, 450],
            ['Espejo luna', 4, 900],
        ];

        foreach ($esperados as [$nombre, $espesor, $precio]) {
            $material = Material::where('name', $nombre)->where('thickness_mm', $espesor)->firstOrFail();

            $this->assertEquals($precio, $material->price, "Precio de {$nombre} de {$espesor} mm");
            $this->assertSame('m²', $material->price_unit);
        }
    }

    public function test_el_acrilico_cuesta_1000_por_m2_en_los_tres_colores(): void
    {
        $this->sembrar();

        foreach (['Acrílico blanco', 'Acrílico transparente', 'Acrílico perla'] as $nombre) {
            $this->assertEquals(1000, Material::where('name', $nombre)->firstOrFail()->price, $nombre);
        }
    }

    public function test_el_aluminio_queda_sin_precio_hasta_recibir_la_lista(): void
    {
        $this->sembrar();

        $conPrecio = Material::whereHas('materialType', fn ($query) => $query->where('name', 'Aluminio'))
            ->whereNotNull('price')
            ->count();

        $this->assertSame(0, $conPrecio);
    }

    public function test_el_policarbonato_cuesta_400_por_m2_y_mide_3_mm_en_todos_los_colores(): void
    {
        $this->sembrar();

        $policarbonatos = Material::whereHas('materialType', fn ($query) => $query->where('name', 'Policarbonato'))->get();

        $this->assertCount(11, $policarbonatos);

        foreach ($policarbonatos as $material) {
            $this->assertEquals(400, $material->price, $material->name);
            $this->assertSame('m²', $material->price_unit, $material->name);
            $this->assertEquals(3, $material->thickness_mm, $material->name);
        }
    }

    public function test_el_policarbonato_trae_los_colores_basicos_y_otro_color(): void
    {
        $this->sembrar();

        $colores = Material::whereHas('materialType', fn ($query) => $query->where('name', 'Policarbonato'))
            ->pluck('color')
            ->all();

        foreach (['Transparente', 'Blanco', 'Negro', 'Azul', 'Rojo', 'Verde', 'Amarillo', 'Naranja', 'Gris', 'Bronce', 'Otro color'] as $color) {
            $this->assertContains($color, $colores);
        }
    }

    public function test_volver_a_sembrar_no_pisa_un_precio_cambiado_por_el_admin(): void
    {
        $this->sembrar();
        $claro = Material::where('name', 'Vidrio claro')->where('thickness_mm', 3)->firstOrFail();
        $claro->update(['price' => 999]);

        $this->sembrar();

        $this->assertEquals(999, $claro->fresh()->price);
        $this->assertSame(1, Material::where('name', 'Vidrio claro')->where('thickness_mm', 3)->count());
    }

    public function test_volver_a_sembrar_no_revive_un_material_eliminado(): void
    {
        $this->sembrar();
        $bronce = Material::where('name', 'Vidrio bronce')->firstOrFail();
        $bronce->delete();

        $this->sembrar();

        $this->assertSoftDeleted($bronce);
        $this->assertSame(0, Material::where('name', 'Vidrio bronce')->count());
    }
}
