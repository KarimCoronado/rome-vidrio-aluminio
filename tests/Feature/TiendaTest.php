<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\MaterialType;
use App\Models\User;
use Database\Seeders\MaterialSeeder;
use Database\Seeders\MaterialTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TiendaTest extends TestCase
{
    use RefreshDatabase;

    /** Crea un material con precio por m² y devuelve el modelo. */
    private function material(MaterialType $tipo, string $nombre, array $atributos = []): Material
    {
        return Material::create(array_merge([
            'material_type_id' => $tipo->id,
            'name' => $nombre,
            'thickness_mm' => 3,
            'price' => 450,
            'price_unit' => 'm²',
            'is_active' => true,
        ], $atributos));
    }

    public function test_cada_tarjeta_de_la_tienda_enlaza_a_la_pagina_de_su_categoria(): void
    {
        $respuesta = $this->get('/tienda')->assertOk();

        foreach (array_keys(config('catalogo.categorias')) as $slug) {
            $respuesta->assertSee(route('tienda.categoria', $slug), false);
        }
    }

    public function test_el_inicio_tambien_enlaza_cada_categoria_a_su_pagina(): void
    {
        $respuesta = $this->get('/')->assertOk();

        foreach (array_keys(config('catalogo.categorias')) as $slug) {
            $respuesta->assertSee(route('tienda.categoria', $slug), false);
        }
    }

    public function test_el_filtro_de_precio_automatico_deja_espejos_marcos_y_policarbonato(): void
    {
        $this->get('/tienda?precio=automatico')
            ->assertOk()
            ->assertViewHas('categorias', fn ($categorias) => $categorias->keys()->sort()->values()->all() === ['espejos', 'marcos', 'policarbonato']);
    }

    public function test_el_filtro_con_asesor_excluye_las_categorias_de_precio_automatico(): void
    {
        $this->get('/tienda?precio=manual')
            ->assertOk()
            ->assertViewHas('categorias', fn ($categorias) => $categorias->has('ventanas')
                && ! $categorias->has('espejos')
                && ! $categorias->has('marcos')
                && ! $categorias->has('policarbonato'));
    }

    public function test_un_filtro_desconocido_se_ignora_y_muestra_todas_las_categorias(): void
    {
        $this->get('/tienda?precio=cualquier-cosa')
            ->assertOk()
            ->assertViewHas('categorias', fn ($categorias) => $categorias->count() === count(config('catalogo.categorias')));

        $this->get('/tienda?precio[]=automatico')
            ->assertOk()
            ->assertViewHas('categorias', fn ($categorias) => $categorias->count() === count(config('catalogo.categorias')));
    }

    public function test_la_pagina_de_cada_categoria_responde_y_muestra_su_nombre(): void
    {
        foreach (config('catalogo.categorias') as $slug => $categoria) {
            $this->get(route('tienda.categoria', $slug))
                ->assertOk()
                ->assertSee($categoria['nombre']);
        }
    }

    public function test_una_categoria_que_no_existe_da_404(): void
    {
        $this->get('/tienda/no-existe')->assertNotFound();

        // La notación de puntos de config() no debe dejar entrar claves internas del arreglo.
        $this->get('/tienda/espejos.nombre')->assertNotFound();
    }

    public function test_espejos_lista_solo_materiales_de_espejo_activos_y_con_precio(): void
    {
        $espejo = MaterialType::create(['name' => 'Espejo']);
        $vidrio = MaterialType::create(['name' => 'Vidrio']);

        $this->material($espejo, 'Espejo luna visible');
        $this->material($espejo, 'Espejo luna inactivo', ['is_active' => false]);
        $this->material($espejo, 'Espejo luna sin precio', ['price' => null]);
        $this->material($vidrio, 'Vidrio claro de otro tipo');

        $this->get(route('tienda.categoria', 'espejos'))
            ->assertOk()
            ->assertSee('Espejo luna visible')
            ->assertViewHas('materiales', fn ($materiales) => $materiales->pluck('name')->all() === ['Espejo luna visible']);
    }

    public function test_policarbonato_lista_solo_materiales_de_policarbonato_activos_y_con_precio(): void
    {
        $policarbonato = MaterialType::create(['name' => 'Policarbonato']);
        $vidrio = MaterialType::create(['name' => 'Vidrio']);

        $this->material($policarbonato, 'Policarbonato azul', ['price' => 400]);
        $this->material($policarbonato, 'Policarbonato inactivo', ['is_active' => false]);
        $this->material($policarbonato, 'Policarbonato sin precio', ['price' => null]);
        $this->material($vidrio, 'Vidrio claro de otro tipo');

        $this->get(route('tienda.categoria', 'policarbonato'))
            ->assertOk()
            ->assertSee('Policarbonato azul')
            ->assertViewHas('materiales', fn ($materiales) => $materiales->pluck('name')->all() === ['Policarbonato azul']);
    }

    public function test_la_pagina_de_policarbonato_ofrece_todos_los_colores_sembrados(): void
    {
        $this->seed([MaterialTypeSeeder::class, MaterialSeeder::class]);

        $this->get(route('tienda.categoria', 'policarbonato'))
            ->assertOk()
            ->assertSee('Policarbonato azul')
            ->assertSee('Otro color')
            ->assertViewHas('materiales', fn ($materiales) => $materiales->count() === 11);
    }

    public function test_una_categoria_de_precio_con_asesor_no_lista_materiales(): void
    {
        $espejo = MaterialType::create(['name' => 'Espejo']);
        $this->material($espejo, 'Espejo luna visible');

        $this->get(route('tienda.categoria', 'ventanas'))
            ->assertOk()
            ->assertViewHas('materiales', fn ($materiales) => $materiales->isEmpty());
    }

    public function test_un_invitado_ve_el_boton_para_iniciar_sesion_y_un_usuario_con_sesion_no(): void
    {
        $this->get(route('tienda.categoria', 'espejos'))
            ->assertOk()
            ->assertSee('Inicia sesión para cotizar')
            ->assertSee(route('login'), false);

        $this->actingAs(User::factory()->create())
            ->get(route('tienda.categoria', 'espejos'))
            ->assertOk()
            ->assertDontSee('Inicia sesión para cotizar');
    }
}
