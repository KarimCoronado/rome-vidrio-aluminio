<?php

namespace Tests\Feature;

use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ConCatalogoDePrueba;
use Tests\TestCase;

class QuoteControllerTest extends TestCase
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

    // ---- Acceso -------------------------------------------------------------------------------

    public function test_un_visitante_es_enviado_a_iniciar_sesion(): void
    {
        $quote = Quote::factory()->create();

        $this->get(route('quotes.index'))->assertRedirect(route('login'));
        $this->get(route('quotes.create'))->assertRedirect(route('login'));
        $this->post(route('quotes.store'), ['lines' => [$this->lineaDeEspejo()]])->assertRedirect(route('login'));
        $this->get(route('quotes.show', $quote))->assertRedirect(route('login'));
        $this->delete(route('quotes.destroy', $quote))->assertRedirect(route('login'));

        $this->assertNotNull($quote->fresh());
        $this->assertSame(1, Quote::count());
    }

    // ---- Formulario ---------------------------------------------------------------------------

    public function test_el_formulario_responde_y_ofrece_todos_los_productos(): void
    {
        $this->actingAs($this->cliente)
            ->get(route('quotes.create'))
            ->assertOk()
            ->assertSee('Nueva cotización')
            ->assertSee('Espejos')
            ->assertSee('Marcos')
            ->assertSee('Policarbonato')
            ->assertSee('Mosquiteros')
            ->assertSee('Ventanas')
            ->assertSee('Enviar cotización')
            ->assertSee('+ Agregar otro producto')
            ->assertSee(config('negocio.cotizacion.aviso_whatsapp'))
            ->assertSee(config('negocio.whatsapp_url'), false);
    }

    public function test_el_formulario_solo_ofrece_materiales_que_se_pueden_cotizar(): void
    {
        $this->actingAs($this->cliente)
            ->get(route('quotes.create'))
            ->assertOk()
            ->assertSee('Espejo luna 4 mm')
            ->assertSee('Vidrio claro 6 mm Transparente')
            ->assertSee('Policarbonato azul 3 mm')
            ->assertDontSee('Espejo antiguo')
            ->assertDontSee('Espejo sin lista');
    }

    public function test_el_formulario_no_muestra_precios_de_los_materiales(): void
    {
        $this->actingAs($this->cliente)
            ->get(route('quotes.create'))
            ->assertOk()
            ->assertDontSee('$450')
            ->assertDontSee('"price"', false)
            ->assertDontSee('unit_price');
    }

    public function test_el_producto_de_la_tienda_llega_preseleccionado(): void
    {
        $this->actingAs($this->cliente)
            ->get(route('quotes.create', ['categoria' => 'policarbonato']))
            ->assertOk()
            ->assertViewHas('lineas', [['category' => 'policarbonato']]);
    }

    public function test_un_producto_desconocido_en_la_direccion_se_ignora(): void
    {
        foreach (['helicopteros', 'espejos.nombre', ''] as $categoria) {
            $this->actingAs($this->cliente)
                ->get(route('quotes.create', ['categoria' => $categoria]))
                ->assertOk()
                ->assertViewHas('lineas', [['category' => '']]);
        }

        $this->actingAs($this->cliente)
            ->get('/cotizaciones/create?categoria[]=espejos')
            ->assertOk()
            ->assertViewHas('lineas', [['category' => '']]);
    }

    public function test_si_la_validacion_falla_el_formulario_conserva_lo_capturado(): void
    {
        $this->actingAs($this->cliente)
            ->from(route('quotes.create'))
            ->followingRedirects()
            ->post(route('quotes.store'), ['lines' => [$this->lineaDeEspejo(['width_cm' => 5, 'notes' => 'Para el baño'])], 'notes' => 'Entrega rápida'])
            ->assertOk()
            ->assertSee('La medida mínima es 10 cm.')
            ->assertSee('Revisa los campos marcados')
            ->assertSee('Para el baño')
            ->assertSee('Entrega rápida')
            ->assertSee('value="5"', false);
    }

    // ---- Crear --------------------------------------------------------------------------------

    public function test_enviar_la_cotizacion_la_guarda_y_lleva_a_su_detalle(): void
    {
        $respuesta = $this->actingAs($this->cliente)->post(route('quotes.store'), [
            'notes' => 'Es para una recámara',
            'lines' => [$this->lineaDeEspejo([
                'installed' => '1', 'frame_line' => 'economico', 'frame_tone' => 'negro', 'quantity' => 2, 'notes' => 'Con orilla pulida',
            ])],
        ]);

        $quote = Quote::firstOrFail();

        $respuesta->assertRedirect(route('quotes.show', $quote))->assertSessionHas('status', 'cotizacion-enviada');

        $this->assertTrue($quote->user->is($this->cliente));
        $this->assertSame('pendiente', $quote->status);
        $this->assertSame('Es para una recámara', $quote->notes);
        $this->assertSame('1941.60', $quote->total);

        $linea = $quote->lines()->firstOrFail();
        $this->assertSame($this->espejo->id, $linea->material_id);
        $this->assertEquals(970.8, $linea->auto_price);
        $this->assertEquals(1941.6, $linea->subtotal);
    }

    public function test_el_cliente_no_puede_poner_precio_estado_ni_dueno(): void
    {
        $otro = User::factory()->create();

        $this->actingAs($this->cliente)->post(route('quotes.store'), [
            'total' => 1, 'status' => 'respondida', 'user_id' => $otro->id, 'response' => 'Aprobada',
            'lines' => [$this->lineaDeEspejo(['auto_price' => 1, 'confirmed_price' => 1, 'subtotal' => 1, 'unit_price' => 1])],
        ])->assertSessionHasNoErrors();

        $quote = Quote::firstOrFail();

        $this->assertTrue($quote->user->is($this->cliente));
        $this->assertSame('pendiente', $quote->status);
        $this->assertNull($quote->response);
        $this->assertSame('450.00', $quote->total);

        $linea = $quote->lines()->firstOrFail();
        $this->assertEquals(450.0, $linea->auto_price);
        $this->assertNull($linea->confirmed_price);
        $this->assertEquals(450.0, $linea->unit_price);
    }

    public function test_una_cotizacion_puede_mezclar_productos_con_precio_y_con_asesor(): void
    {
        $this->actingAs($this->cliente)->post(route('quotes.store'), [
            'lines' => [$this->lineaDeEspejo(), $this->lineaDeMarco(), $this->lineaConAsesor()],
        ])->assertSessionHasNoErrors();

        $quote = Quote::firstOrFail();

        $this->assertSame(3, $quote->lines()->count());
        $this->assertNull($quote->total);
        $this->assertSame([$this->espejo->id, $this->vidrio->id, null], $quote->lines()->pluck('material_id')->all());
    }

    public function test_un_cliente_puede_tener_varias_cotizaciones(): void
    {
        foreach ([1, 2, 3] as $vez) {
            $this->actingAs($this->cliente)->post(route('quotes.store'), ['lines' => [$this->lineaDeEspejo()]]);
        }

        $this->assertSame(3, $this->cliente->quotes()->count());
    }

    // ---- Listado ------------------------------------------------------------------------------

    public function test_el_listado_responde_y_muestra_solo_las_cotizaciones_del_cliente(): void
    {
        $propia = Quote::factory()->for($this->cliente)->create(['total' => 1234.5]);
        $ajena = Quote::factory()->create();

        $this->actingAs($this->cliente)
            ->get(route('quotes.index'))
            ->assertOk()
            ->assertSee('Mis cotizaciones')
            ->assertSee($propia->folio())
            ->assertSee('$1,234.50')
            ->assertSee('Pendiente')
            ->assertDontSee($ajena->folio());
    }

    public function test_el_listado_sin_cotizaciones_invita_a_pedir_la_primera(): void
    {
        $this->actingAs($this->cliente)
            ->get(route('quotes.index'))
            ->assertOk()
            ->assertSee('Todavía no has pedido ninguna cotización')
            ->assertSee(route('quotes.create'), false);
    }

    public function test_el_listado_cuenta_los_productos_y_marca_los_totales_por_confirmar(): void
    {
        $quote = Quote::factory()->for($this->cliente)->create(['total' => null]);
        QuoteLine::factory()->count(2)->for($quote)->create();

        $this->actingAs($this->cliente)
            ->get(route('quotes.index'))
            ->assertOk()
            ->assertSee('2 productos')
            ->assertSee('Por confirmar');
    }

    public function test_el_listado_se_pagina_de_diez_en_diez_sin_una_consulta_por_cotizacion(): void
    {
        Quote::factory()->count(12)->for($this->cliente)->create()->each(fn (Quote $quote) => QuoteLine::factory()->for($quote)->create());

        $this->actingAs($this->cliente)
            ->get(route('quotes.index'))
            ->assertOk()
            ->assertViewHas('quotes', fn ($quotes) => $quotes->count() === 10 && $quotes->total() === 12);
    }

    // ---- Detalle ------------------------------------------------------------------------------

    public function test_el_detalle_muestra_las_lineas_con_sus_precios(): void
    {
        $this->actingAs($this->cliente)->post(route('quotes.store'), [
            'notes' => 'Entregar en planta alta',
            'lines' => [$this->lineaDeEspejo(['installed' => '1', 'frame_line' => 'economico', 'frame_tone' => 'negro', 'quantity' => 2]), $this->lineaConAsesor()],
        ]);

        $quote = Quote::firstOrFail();

        $this->actingAs($this->cliente)
            ->followingRedirects()
            ->get(route('quotes.show', $quote))
            ->assertOk()
            ->assertSee('Cotización '.$quote->folio())
            ->assertSee('Espejos')
            ->assertSee('Espejo luna 4 mm')
            ->assertSee('100 × 100 cm')
            ->assertSee('Económico, negro')
            ->assertSee('Incluida')
            ->assertSee('2 piezas')
            ->assertSee('$970.80 por pieza')
            ->assertSee('$1,941.60')
            ->assertSee('Mosquiteros')
            ->assertSee('El taller te dará el precio de este producto.')
            ->assertSee('Por confirmar')
            ->assertSee('Entregar en planta alta')
            ->assertSee(config('negocio.cotizacion.aviso_whatsapp'))
            ->assertSee('Los precios no incluyen IVA');
    }

    public function test_justo_despues_de_enviarla_el_detalle_confirma_que_se_recibio(): void
    {
        $this->actingAs($this->cliente)
            ->followingRedirects()
            ->post(route('quotes.store'), ['lines' => [$this->lineaDeEspejo()]])
            ->assertOk()
            ->assertSee('Recibimos tu cotización.');

        $this->actingAs($this->cliente)
            ->get(route('quotes.show', Quote::firstOrFail()))
            ->assertDontSee('Recibimos tu cotización.');
    }

    public function test_el_detalle_muestra_el_precio_confirmado_y_la_respuesta_del_taller(): void
    {
        $quote = Quote::factory()->for($this->cliente)->create(['status' => 'respondida', 'response' => 'Podemos instalarlo el viernes.', 'total' => 500]);
        QuoteLine::factory()->for($quote)->create([
            'category' => 'espejos', 'material_name' => 'Espejo luna 4 mm', 'width_cm' => 100, 'height_cm' => 100,
            'auto_price' => 450, 'confirmed_price' => 500, 'subtotal' => 500, 'material_id' => $this->espejo->id,
        ]);

        $this->actingAs($this->cliente)
            ->get(route('quotes.show', $quote))
            ->assertOk()
            ->assertSee('Respondida')
            ->assertSee('$500.00 por pieza')
            ->assertSee('(confirmado por el taller)')
            ->assertSee('Respuesta del taller')
            ->assertSee('Podemos instalarlo el viernes.')
            ->assertDontSee('Eliminar cotización');
    }

    public function test_un_cliente_no_puede_ver_la_cotizacion_de_otro(): void
    {
        $ajena = Quote::factory()->create();

        $this->actingAs($this->cliente)->get(route('quotes.show', $ajena))->assertForbidden();
    }

    public function test_el_admin_puede_ver_la_cotizacion_de_un_cliente(): void
    {
        $quote = Quote::factory()->for($this->cliente)->create();

        $this->actingAs(User::factory()->admin()->create())->get(route('quotes.show', $quote))->assertOk()->assertSee($quote->folio());
    }

    public function test_una_cotizacion_que_no_existe_da_404(): void
    {
        $this->actingAs($this->cliente)->get(route('quotes.show', 999))->assertNotFound();
    }

    // ---- Eliminar -----------------------------------------------------------------------------

    public function test_el_cliente_elimina_su_cotizacion_pendiente_y_vuelve_al_listado(): void
    {
        $quote = Quote::factory()->for($this->cliente)->create();
        QuoteLine::factory()->count(2)->for($quote)->create();

        $this->actingAs($this->cliente)
            ->delete(route('quotes.destroy', $quote))
            ->assertRedirect(route('quotes.index'))
            ->assertSessionHas('status', 'cotizacion-eliminada');

        // Para el cliente ya no existe, pero el taller la conserva: borrado lógico, estado cancelada y líneas intactas.
        $this->assertSoftDeleted($quote);
        $this->assertSame('cancelada', Quote::withTrashed()->findOrFail($quote->id)->status);
        $this->assertSame(2, QuoteLine::count());
        $this->assertSame(0, Quote::count());
    }

    public function test_el_listado_avisa_que_la_cotizacion_se_elimino(): void
    {
        $quote = Quote::factory()->for($this->cliente)->create();

        $this->actingAs($this->cliente)
            ->followingRedirects()
            ->delete(route('quotes.destroy', $quote))
            ->assertOk()
            ->assertSee('La cotización se eliminó.');
    }

    public function test_el_cliente_no_elimina_una_cotizacion_que_el_taller_ya_respondio(): void
    {
        $quote = Quote::factory()->for($this->cliente)->create(['status' => 'respondida']);

        $this->actingAs($this->cliente)->delete(route('quotes.destroy', $quote))->assertForbidden();

        $this->assertModelExists($quote);
    }

    public function test_un_cliente_no_elimina_la_cotizacion_de_otro(): void
    {
        $ajena = Quote::factory()->create();

        $this->actingAs($this->cliente)->delete(route('quotes.destroy', $ajena))->assertForbidden();

        $this->assertModelExists($ajena);
    }

    // ---- Navegación ---------------------------------------------------------------------------

    public function test_el_cliente_ve_en_su_panel_los_accesos_a_cotizar_y_a_sus_cotizaciones(): void
    {
        $this->actingAs($this->cliente)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Nueva cotización')
            ->assertSee(route('quotes.create'), false)
            ->assertSee('Mis cotizaciones')
            ->assertSee(route('quotes.index'), false);
    }

    public function test_el_admin_no_ve_mis_cotizaciones_en_su_barra(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Mis cotizaciones')
            ->assertDontSee(route('quotes.create'), false);
    }

    public function test_la_pagina_de_un_producto_lleva_al_formulario_con_el_producto_elegido(): void
    {
        $this->actingAs($this->cliente)
            ->get(route('tienda.categoria', 'espejos'))
            ->assertOk()
            ->assertSee('Cotizar espejos')
            ->assertSee(route('quotes.create', ['categoria' => 'espejos']), false)
            ->assertDontSee('Muy pronto');
    }
}
