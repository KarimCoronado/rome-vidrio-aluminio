<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\MaterialType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * CRUD de tipos de material: quién puede entrar, validación y las dos protecciones del cotizador
 * (los tipos que usa se identifican por su nombre, y un tipo con materiales no se elimina).
 */
class MaterialTypeCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private function datosValidos(array $cambios = []): array
    {
        return array_merge(['name' => 'Cristal templado', 'description' => 'Vidrio de seguridad para canceles y puertas.'], $cambios);
    }

    // ---- Acceso ---------------------------------------------------------------------------------

    public function test_un_visitante_es_enviado_al_login(): void
    {
        $tipo = MaterialType::factory()->create();

        $this->get(route('admin.material-types.index'))->assertRedirect('/login');
        $this->get(route('admin.material-types.create'))->assertRedirect('/login');
        $this->get(route('admin.material-types.show', $tipo))->assertRedirect('/login');
        $this->post(route('admin.material-types.store'), $this->datosValidos())->assertRedirect('/login');
        $this->delete(route('admin.material-types.destroy', $tipo))->assertRedirect('/login');

        $this->assertSame(1, MaterialType::count());
    }

    public function test_un_cliente_no_puede_usar_ninguna_parte_del_modulo(): void
    {
        $tipo = MaterialType::factory()->create(['name' => 'Tipo original']);
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.material-types.index'))->assertForbidden();
        $this->get(route('admin.material-types.create'))->assertForbidden();
        $this->get(route('admin.material-types.show', $tipo))->assertForbidden();
        $this->get(route('admin.material-types.edit', $tipo))->assertForbidden();
        $this->post(route('admin.material-types.store'), $this->datosValidos())->assertForbidden();
        $this->put(route('admin.material-types.update', $tipo), $this->datosValidos(['name' => 'Cambiado']))->assertForbidden();
        $this->delete(route('admin.material-types.destroy', $tipo))->assertForbidden();

        $this->assertSame(1, MaterialType::count());
        $this->assertSame('Tipo original', $tipo->fresh()->name);
    }

    // ---- Listado --------------------------------------------------------------------------------

    public function test_el_admin_ve_el_listado_con_la_cantidad_de_materiales(): void
    {
        $con = MaterialType::factory()->create(['name' => 'Tipo con materiales']);
        Material::factory()->count(2)->create(['material_type_id' => $con->id]);
        MaterialType::factory()->create(['name' => 'Tipo vacio']);

        $this->actingAs($this->admin)
            ->get(route('admin.material-types.index'))
            ->assertOk()
            ->assertSee('Tipos de material')
            ->assertSee('Tipo con materiales')
            ->assertSee('Tipo vacio')
            ->assertViewHas('types', fn ($tipos) => (int) $tipos->firstWhere('name', 'Tipo con materiales')->materials_count === 2
                && (int) $tipos->firstWhere('name', 'Tipo vacio')->materials_count === 0);
    }

    public function test_el_listado_marca_los_tipos_que_usa_el_cotizador(): void
    {
        MaterialType::factory()->create(['name' => 'Cristal templado']);

        $this->actingAs($this->admin)->get(route('admin.material-types.index'))->assertOk()->assertDontSee('Lo usa el cotizador');

        MaterialType::factory()->create(['name' => 'Espejo']);

        $this->actingAs($this->admin)->get(route('admin.material-types.index'))->assertOk()->assertSee('Lo usa el cotizador');
    }

    public function test_el_listado_no_genera_consultas_n_mas_1(): void
    {
        MaterialType::factory()->count(3)->create()->each(
            fn ($tipo) => Material::factory()->count(2)->create(['material_type_id' => $tipo->id])
        );

        // Con preventLazyLoading activo, una relación sin cargar provocaría un error 500.
        $this->actingAs($this->admin)->get(route('admin.material-types.index'))->assertOk();
    }

    public function test_el_listado_se_pagina_de_diez_en_diez(): void
    {
        MaterialType::factory()->count(12)->create();

        $this->actingAs($this->admin)
            ->get(route('admin.material-types.index'))
            ->assertOk()
            ->assertViewHas('types', fn ($tipos) => $tipos->count() === 10 && $tipos->total() === 12);
    }

    public function test_el_boton_de_eliminar_solo_aparece_en_los_tipos_que_se_pueden_eliminar(): void
    {
        $libre = MaterialType::factory()->create(['name' => 'Tipo libre']);
        $conMateriales = MaterialType::factory()->create(['name' => 'Tipo con materiales']);
        Material::factory()->create(['material_type_id' => $conMateriales->id]);
        $protegido = MaterialType::factory()->create(['name' => 'Vidrio']);

        $this->actingAs($this->admin)
            ->get(route('admin.material-types.index'))
            ->assertOk()
            ->assertSee('action="'.route('admin.material-types.destroy', $libre).'"', false)
            ->assertDontSee('action="'.route('admin.material-types.destroy', $conMateriales).'"', false)
            ->assertDontSee('action="'.route('admin.material-types.destroy', $protegido).'"', false)
            ->assertSee('En uso');
    }

    // ---- Alta -----------------------------------------------------------------------------------

    public function test_el_formulario_de_alta_responde(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.material-types.create'))
            ->assertOk()
            ->assertSee('Nuevo tipo de material')
            ->assertSee('name="name"', false)
            ->assertSee('name="description"', false);
    }

    public function test_el_admin_puede_crear_un_tipo(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.material-types.store'), $this->datosValidos())
            ->assertRedirect(route('admin.material-types.index'))
            ->assertSessionHas('status', 'Tipo «Cristal templado» creado.');

        $this->assertDatabaseHas('material_types', ['name' => 'Cristal templado', 'description' => 'Vidrio de seguridad para canceles y puertas.']);
    }

    public function test_la_descripcion_es_opcional(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.material-types.store'), ['name' => 'Cristal templado'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.material-types.index'));

        $this->assertNull(MaterialType::firstWhere('name', 'Cristal templado')->description);
    }

    public function test_el_nombre_es_obligatorio(): void
    {
        foreach ([null, ''] as $nombre) {
            $this->actingAs($this->admin)
                ->post(route('admin.material-types.store'), $this->datosValidos(['name' => $nombre]))
                ->assertSessionHasErrors(['name' => 'El nombre es obligatorio.']);
        }

        $this->assertSame(0, MaterialType::count());
    }

    public function test_el_nombre_no_puede_pasar_de_80_caracteres(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.material-types.store'), $this->datosValidos(['name' => str_repeat('a', 81)]))
            ->assertSessionHasErrors(['name' => 'El nombre no puede pasar de 80 caracteres.']);

        $this->assertSame(0, MaterialType::count());
    }

    public function test_un_nombre_de_exactamente_80_caracteres_es_valido(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.material-types.store'), $this->datosValidos(['name' => str_repeat('a', 80)]))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, MaterialType::count());
    }

    public function test_el_nombre_no_se_puede_repetir(): void
    {
        MaterialType::factory()->create(['name' => 'Cristal templado']);

        $this->actingAs($this->admin)
            ->post(route('admin.material-types.store'), $this->datosValidos())
            ->assertSessionHasErrors(['name' => 'Ya existe un tipo de material con ese nombre.']);

        $this->assertSame(1, MaterialType::count());
    }

    public function test_la_descripcion_no_puede_pasar_de_1000_caracteres(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.material-types.store'), $this->datosValidos(['description' => str_repeat('a', 1001)]))
            ->assertSessionHasErrors(['description' => 'La descripción no puede pasar de 1000 caracteres.']);

        $this->assertSame(0, MaterialType::count());
    }

    public function test_si_la_validacion_falla_el_formulario_conserva_lo_capturado(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.material-types.create'))
            ->followingRedirects()
            ->post(route('admin.material-types.store'), $this->datosValidos(['name' => '', 'description' => 'Descripción que no se debe perder']))
            ->assertOk()
            ->assertSee('El nombre es obligatorio.')
            ->assertSee('Descripción que no se debe perder');
    }

    public function test_un_tipo_nuevo_aparece_al_dar_de_alta_un_material(): void
    {
        $this->actingAs($this->admin)->post(route('admin.material-types.store'), $this->datosValidos())->assertSessionHasNoErrors();

        $this->get(route('admin.materials.create'))->assertOk()->assertSee('Cristal templado');
    }

    // ---- Detalle --------------------------------------------------------------------------------

    public function test_el_detalle_lista_solo_los_materiales_de_ese_tipo(): void
    {
        $tipo = MaterialType::factory()->create(['name' => 'Cristal templado']);
        Material::factory()->create(['material_type_id' => $tipo->id, 'name' => 'Cristal de seis milimetros']);
        Material::factory()->create(['material_type_id' => $tipo->id, 'name' => 'Cristal descontinuado', 'is_active' => false]);
        Material::factory()->create(['material_type_id' => $tipo->id, 'name' => 'Cristal borrado'])->delete();
        Material::factory()->create(['name' => 'Material de otro tipo']);

        $this->actingAs($this->admin)
            ->get(route('admin.material-types.show', $tipo))
            ->assertOk()
            ->assertSee('Cristal templado')
            ->assertSee('Cristal de seis milimetros')
            ->assertSee('Cristal descontinuado')
            ->assertSee('No disponible')
            ->assertDontSee('Cristal borrado')
            ->assertDontSee('Material de otro tipo');
    }

    public function test_el_detalle_de_un_tipo_sin_materiales_lo_dice(): void
    {
        $tipo = MaterialType::factory()->create();

        $this->actingAs($this->admin)
            ->get(route('admin.material-types.show', $tipo))
            ->assertOk()
            ->assertSee('Este tipo todavía no tiene materiales.');
    }

    // ---- Edición --------------------------------------------------------------------------------

    public function test_el_formulario_de_edicion_trae_los_datos_actuales(): void
    {
        $tipo = MaterialType::factory()->create(['name' => 'Cristal templado', 'description' => 'Descripción guardada']);

        $this->actingAs($this->admin)
            ->get(route('admin.material-types.edit', $tipo))
            ->assertOk()
            ->assertSee('Editar tipo de material')
            ->assertSee('value="Cristal templado"', false)
            ->assertSee('Descripción guardada')
            ->assertSee(route('admin.material-types.update', $tipo), false)
            ->assertDontSee('no se puede cambiar');
    }

    public function test_el_admin_puede_editar_un_tipo(): void
    {
        $tipo = MaterialType::factory()->create();

        $this->actingAs($this->admin)
            ->put(route('admin.material-types.update', $tipo), $this->datosValidos())
            ->assertRedirect(route('admin.material-types.index'))
            ->assertSessionHas('status', 'Tipo «Cristal templado» actualizado.');

        $this->assertDatabaseHas('material_types', ['id' => $tipo->id, 'name' => 'Cristal templado']);
    }

    public function test_se_puede_guardar_un_tipo_con_su_mismo_nombre(): void
    {
        $tipo = MaterialType::factory()->create(['name' => 'Cristal templado']);

        $this->actingAs($this->admin)
            ->put(route('admin.material-types.update', $tipo), $this->datosValidos(['description' => 'Descripción nueva']))
            ->assertSessionHasNoErrors();

        $this->assertSame('Descripción nueva', $tipo->fresh()->description);
    }

    public function test_no_se_puede_renombrar_un_tipo_con_el_nombre_de_otro(): void
    {
        MaterialType::factory()->create(['name' => 'Cristal templado']);
        $tipo = MaterialType::factory()->create(['name' => 'Otro tipo']);

        $this->actingAs($this->admin)
            ->put(route('admin.material-types.update', $tipo), $this->datosValidos())
            ->assertSessionHasErrors(['name' => 'Ya existe un tipo de material con ese nombre.']);

        $this->assertSame('Otro tipo', $tipo->fresh()->name);
    }

    // ---- Tipos que usa el cotizador -------------------------------------------------------------

    public function test_los_nombres_protegidos_salen_de_la_configuracion_del_cotizador(): void
    {
        $protegidos = MaterialType::nombresProtegidos();

        foreach (['Vidrio', 'Espejo', 'Policarbonato'] as $nombre) {
            $this->assertContains($nombre, $protegidos);
        }

        $this->assertNotContains('Aluminio', $protegidos);
        $this->assertNotContains('Acrílico', $protegidos);
        $this->assertSame(array_values(array_unique($protegidos)), $protegidos);
    }

    public function test_un_tipo_se_reconoce_como_protegido_por_su_nombre(): void
    {
        $this->assertTrue((new MaterialType(['name' => 'Espejo']))->esProtegido());
        $this->assertFalse((new MaterialType(['name' => 'Acrílico']))->esProtegido());
        $this->assertFalse((new MaterialType(['name' => 'espejo']))->esProtegido());
    }

    public function test_un_tipo_que_usa_el_cotizador_no_se_puede_renombrar(): void
    {
        $tipo = MaterialType::factory()->create(['name' => 'Espejo']);

        $this->actingAs($this->admin)
            ->put(route('admin.material-types.update', $tipo), ['name' => 'Espejos', 'description' => 'x'])
            ->assertSessionHasErrors(['name' => 'El cotizador usa este tipo por su nombre, así que no se puede renombrar.']);

        $this->assertSame('Espejo', $tipo->fresh()->name);
    }

    public function test_de_un_tipo_que_usa_el_cotizador_si_se_puede_cambiar_la_descripcion(): void
    {
        $tipo = MaterialType::factory()->create(['name' => 'Espejo']);

        $this->actingAs($this->admin)
            ->put(route('admin.material-types.update', $tipo), ['name' => 'Espejo', 'description' => 'Espejos de luna a la medida.'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.material-types.index'));

        $this->assertSame('Espejo', $tipo->fresh()->name);
        $this->assertSame('Espejos de luna a la medida.', $tipo->fresh()->description);
    }

    public function test_el_formulario_de_un_tipo_protegido_muestra_el_nombre_de_solo_lectura(): void
    {
        $tipo = MaterialType::factory()->create(['name' => 'Espejo']);

        $this->actingAs($this->admin)
            ->get(route('admin.material-types.edit', $tipo))
            ->assertOk()
            ->assertSee('readonly', false)
            ->assertSee('no se puede cambiar');
    }

    public function test_un_tipo_que_usa_el_cotizador_no_se_puede_eliminar(): void
    {
        $tipo = MaterialType::factory()->create(['name' => 'Policarbonato']);

        $this->actingAs($this->admin)
            ->delete(route('admin.material-types.destroy', $tipo))
            ->assertRedirect(route('admin.material-types.index'))
            ->assertSessionHas('error', 'El cotizador usa este tipo por su nombre, así que no se puede eliminar.');

        $this->assertDatabaseHas('material_types', ['id' => $tipo->id]);
    }

    // ---- Eliminar -------------------------------------------------------------------------------

    public function test_el_admin_puede_eliminar_un_tipo_sin_materiales(): void
    {
        $tipo = MaterialType::factory()->create(['name' => 'Cristal templado']);

        $this->actingAs($this->admin)
            ->delete(route('admin.material-types.destroy', $tipo))
            ->assertRedirect(route('admin.material-types.index'))
            ->assertSessionHas('status', 'Tipo «Cristal templado» eliminado.');

        $this->assertDatabaseMissing('material_types', ['id' => $tipo->id]);
    }

    public function test_un_tipo_con_materiales_no_se_puede_eliminar(): void
    {
        $tipo = MaterialType::factory()->create(['name' => 'Cristal templado']);
        $material = Material::factory()->create(['material_type_id' => $tipo->id]);

        $this->actingAs($this->admin)
            ->delete(route('admin.material-types.destroy', $tipo))
            ->assertRedirect(route('admin.material-types.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('material_types', ['id' => $tipo->id]);
        $this->assertNotNull($material->fresh());
    }

    public function test_un_tipo_cuyos_materiales_estan_eliminados_tampoco_se_puede_eliminar(): void
    {
        // El borrado lógico deja la fila: sin esta regla la base de datos rechazaría el borrado con un error 500.
        $tipo = MaterialType::factory()->create(['name' => 'Cristal templado']);
        Material::factory()->create(['material_type_id' => $tipo->id])->delete();

        $this->actingAs($this->admin)
            ->delete(route('admin.material-types.destroy', $tipo))
            ->assertRedirect(route('admin.material-types.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('material_types', ['id' => $tipo->id]);
        $this->assertSame(1, Material::onlyTrashed()->count());
    }

    public function test_el_mensaje_de_error_se_muestra_en_el_listado(): void
    {
        $tipo = MaterialType::factory()->create(['name' => 'Cristal templado']);
        Material::factory()->create(['material_type_id' => $tipo->id]);

        $this->actingAs($this->admin)
            ->followingRedirects()
            ->delete(route('admin.material-types.destroy', $tipo))
            ->assertOk()
            ->assertSee('Este tipo tiene materiales');
    }

    // ---- Navegación -----------------------------------------------------------------------------

    public function test_el_admin_encuentra_los_tipos_en_su_panel_y_en_la_barra(): void
    {
        $enlace = route('admin.material-types.index');

        $this->actingAs($this->admin)->get(route('admin.index'))->assertOk()->assertSee($enlace, false)->assertSee('Tipos de material');
        $this->get(route('dashboard'))->assertOk()->assertSee($enlace, false);
    }

    public function test_el_cliente_no_ve_el_enlace_a_los_tipos(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('admin.material-types.index'), false);
    }
}
