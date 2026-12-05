<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\MaterialType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaterialCrudTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private function datosValidos(array $cambios = []): array
    {
        return array_merge([
            'material_type_id' => MaterialType::factory()->create()->id,
            'name' => 'Vidrio claro',
            'description' => 'Vidrio transparente para ventanas.',
            'thickness_mm' => 6,
            'color' => 'Transparente',
            'price' => 320.50,
            'price_unit' => 'm²',
            'is_active' => 1,
        ], $cambios);
    }

    public function test_un_visitante_es_enviado_al_login(): void
    {
        $this->get(route('admin.materials.index'))->assertRedirect('/login');
    }

    public function test_un_cliente_no_puede_ver_el_listado(): void
    {
        $cliente = User::factory()->create();

        $this->actingAs($cliente)->get(route('admin.materials.index'))->assertForbidden();
    }

    public function test_el_admin_ve_el_listado_de_materiales(): void
    {
        $admin = User::factory()->admin()->create();
        Material::factory()->create(['name' => 'Vidrio filtrasol']);

        $this->actingAs($admin)
            ->get(route('admin.materials.index'))
            ->assertOk()
            ->assertSee('Vidrio filtrasol');
    }

    public function test_el_listado_no_genera_consultas_n_mas_1(): void
    {
        $admin = User::factory()->admin()->create();
        Material::factory()->count(3)->create();

        // Con preventLazyLoading activo, olvidar with('materialType') provoca un error 500.
        $this->actingAs($admin)->get(route('admin.materials.index'))->assertOk();
    }

    public function test_el_admin_ve_el_detalle_de_un_material(): void
    {
        $admin = User::factory()->admin()->create();
        $material = Material::factory()->create(['name' => 'Acrilico negro']);

        $this->actingAs($admin)
            ->get(route('admin.materials.show', $material))
            ->assertOk()
            ->assertSee('Acrilico negro')
            ->assertSee($material->materialType->name);
    }

    public function test_el_admin_puede_crear_un_material(): void
    {
        $admin = User::factory()->admin()->create();
        $datos = $this->datosValidos();

        $this->actingAs($admin)
            ->post(route('admin.materials.store'), $datos)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.materials.index'));

        $this->assertDatabaseHas('materials', [
            'name' => 'Vidrio claro',
            'material_type_id' => $datos['material_type_id'],
        ]);
    }

    public function test_un_cliente_no_puede_crear_materiales(): void
    {
        $cliente = User::factory()->create();

        $this->actingAs($cliente)
            ->post(route('admin.materials.store'), $this->datosValidos())
            ->assertForbidden();

        $this->assertDatabaseCount('materials', 0);
    }

    public function test_crear_con_datos_incorrectos_falla_la_validacion(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.materials.store'), [
                'name' => '',
                'material_type_id' => 9999,
                'thickness_mm' => 'abc',
                'price' => -5,
            ])
            ->assertSessionHasErrors(['name', 'material_type_id', 'thickness_mm', 'price']);

        $this->assertDatabaseCount('materials', 0);
    }

    public function test_el_precio_exige_su_unidad(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.materials.store'), $this->datosValidos(['price_unit' => null]))
            ->assertSessionHasErrors('price_unit');
    }

    public function test_el_admin_puede_actualizar_un_material(): void
    {
        $admin = User::factory()->admin()->create();
        $material = Material::factory()->create(['name' => 'Nombre viejo']);

        $this->actingAs($admin)
            ->put(route('admin.materials.update', $material), $this->datosValidos([
                'material_type_id' => $material->material_type_id,
                'name' => 'Nombre nuevo',
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.materials.index'));

        $this->assertSame('Nombre nuevo', $material->fresh()->name);
    }

    public function test_el_admin_elimina_un_material_con_borrado_logico(): void
    {
        $admin = User::factory()->admin()->create();
        $material = Material::factory()->create(['name' => 'Material fantasma']);

        $this->actingAs($admin)
            ->delete(route('admin.materials.destroy', $material))
            ->assertRedirect(route('admin.materials.index'));

        $this->assertSoftDeleted($material);

        $this->actingAs($admin)
            ->get(route('admin.materials.index'))
            ->assertOk()
            ->assertViewHas('materials', fn ($materials) => ! $materials->contains('id', $material->id));
    }

    public function test_un_cliente_no_puede_eliminar_materiales(): void
    {
        $cliente = User::factory()->create();
        $material = Material::factory()->create();

        $this->actingAs($cliente)
            ->delete(route('admin.materials.destroy', $material))
            ->assertForbidden();

        $this->assertNotSoftDeleted($material);
    }
}
