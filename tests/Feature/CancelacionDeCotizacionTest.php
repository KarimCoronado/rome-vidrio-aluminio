<?php

namespace Tests\Feature;

use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cuando el cliente borra su cotización desaparece de su cuenta, pero el taller la conserva
 * con estado "cancelada" (borrado lógico) para tener el registro de lo que se pidió.
 */
class CancelacionDeCotizacionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $cliente;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->cliente = User::factory()->create(['name' => 'Ana Prueba', 'email' => 'ana.prueba@example.com']);
    }

    /** Una cotización pendiente de $900 de la clienta, con una línea de espejo. */
    private function cotizacion(): Quote
    {
        $quote = Quote::factory()->for($this->cliente)->create(['total' => 900, 'notes' => 'Para la sala']);
        QuoteLine::factory()->create([
            'quote_id' => $quote->id, 'category' => 'espejos', 'material_name' => 'Espejo luna 4 mm', 'shape' => 'rectangulo',
            'width_cm' => 100, 'height_cm' => 100, 'quantity' => 2, 'calculation_method' => 'espejo', 'auto_price' => 450, 'subtotal' => 900,
        ]);

        return $quote;
    }

    private function cancelarComoCliente(Quote $quote): void
    {
        $this->actingAs($this->cliente)->delete(route('quotes.destroy', $quote))->assertRedirect(route('quotes.index'));
    }

    // ---- Lo que pasa al cancelar ----------------------------------------------------------------

    public function test_cancelar_guarda_el_estado_la_fecha_y_deja_todo_lo_demas_intacto(): void
    {
        $quote = $this->cotizacion();

        $this->cancelarComoCliente($quote);

        $guardada = Quote::withTrashed()->findOrFail($quote->id);
        $this->assertSame('cancelada', $guardada->status);
        $this->assertNotNull($guardada->deleted_at);
        $this->assertTrue($guardada->trashed());
        $this->assertSame($this->cliente->id, $guardada->user_id);
        $this->assertSame('900.00', $guardada->total);
        $this->assertSame('Para la sala', $guardada->notes);
        $this->assertSame(1, $guardada->lines()->count());
    }

    public function test_las_canceladas_no_salen_en_las_consultas_normales_pero_si_con_with_trashed(): void
    {
        $quote = $this->cotizacion();

        $quote->cancelar();

        $this->assertSame('cancelada', Quote::onlyTrashed()->findOrFail($quote->id)->status);
        $this->assertSame(0, Quote::where('status', 'cancelada')->count(), 'Las canceladas no salen en las consultas normales.');
        $this->assertSame(1, Quote::withTrashed()->where('status', 'cancelada')->count());
    }

    public function test_para_el_cliente_la_cotizacion_cancelada_ya_no_existe(): void
    {
        $quote = $this->cotizacion();
        $otra = Quote::factory()->for($this->cliente)->create();

        $this->cancelarComoCliente($quote);

        $this->actingAs($this->cliente)
            ->get(route('quotes.index'))
            ->assertOk()
            ->assertDontSee($quote->folio())
            ->assertSee($otra->folio());

        $this->actingAs($this->cliente)->get(route('quotes.show', $quote))->assertNotFound();
    }

    public function test_cancelar_dos_veces_la_misma_cotizacion_da_404(): void
    {
        $quote = $this->cotizacion();

        $this->cancelarComoCliente($quote);

        $this->actingAs($this->cliente)->delete(route('quotes.destroy', $quote))->assertNotFound();
        $this->assertSame('cancelada', Quote::withTrashed()->findOrFail($quote->id)->status);
    }

    public function test_el_aviso_de_eliminar_le_dice_al_cliente_que_el_taller_la_conserva(): void
    {
        $quote = $this->cotizacion();

        $this->actingAs($this->cliente)
            ->get(route('quotes.show', $quote))
            ->assertOk()
            ->assertSee('el taller la conservará como cancelada');
    }

    // ---- Lo que ve el taller -------------------------------------------------------------------

    public function test_el_admin_ve_la_cancelada_en_el_listado_con_su_estado_y_fecha(): void
    {
        $quote = $this->cotizacion();
        $this->cancelarComoCliente($quote);

        $this->actingAs($this->admin)
            ->get(route('admin.quotes.index'))
            ->assertOk()
            ->assertSee($quote->folio())
            ->assertSee('Ana Prueba')
            ->assertSee('Cancelada')
            ->assertSee('El cliente la canceló el')
            ->assertSee('Canceladas');
    }

    public function test_el_listado_se_filtra_por_canceladas_y_cuenta_cuantas_hay(): void
    {
        $cancelada = $this->cotizacion();
        $this->cancelarComoCliente($cancelada);
        $pendiente = $this->cotizacion();

        $this->actingAs($this->admin)
            ->get(route('admin.quotes.index', ['estado' => 'cancelada']))
            ->assertOk()
            ->assertSee($cancelada->folio())
            ->assertDontSee($pendiente->folio())
            ->assertViewHas('conteos', ['pendiente' => 1, 'respondida' => 0, 'cancelada' => 1]);

        $this->actingAs($this->admin)
            ->get(route('admin.quotes.index', ['estado' => 'pendiente']))
            ->assertOk()
            ->assertSee($pendiente->folio())
            ->assertDontSee($cancelada->folio());
    }

    public function test_sin_filtro_el_listado_incluye_las_canceladas_y_se_pueden_buscar(): void
    {
        $cancelada = $this->cotizacion();
        $this->cancelarComoCliente($cancelada);

        $this->actingAs($this->admin)->get(route('admin.quotes.index'))->assertSee($cancelada->folio());

        foreach (['Ana', $cancelada->folio(), 'ana.prueba@'] as $busqueda) {
            $this->actingAs($this->admin)
                ->get(route('admin.quotes.index', ['buscar' => $busqueda]))
                ->assertOk()
                ->assertSee($cancelada->folio());
        }
    }

    public function test_el_admin_abre_el_detalle_de_una_cancelada_solo_para_consulta(): void
    {
        $quote = $this->cotizacion();
        $this->cancelarComoCliente($quote);

        $this->actingAs($this->admin)
            ->get(route('admin.quotes.show', $quote))
            ->assertOk()
            ->assertSee('Cotización '.$quote->folio())
            ->assertSee('El cliente canceló esta cotización.')
            ->assertSee('Espejo luna 4 mm')
            ->assertSee('Para la sala')
            ->assertSee('<fieldset class="m-0 min-w-0 space-y-6 border-0 p-0" disabled>', false)
            ->assertDontSee('Guardar cambios');
    }

    public function test_el_detalle_de_una_pendiente_si_se_puede_guardar(): void
    {
        $quote = $this->cotizacion();

        $this->actingAs($this->admin)
            ->get(route('admin.quotes.show', $quote))
            ->assertOk()
            ->assertSee('Guardar cambios')
            ->assertDontSee('El cliente canceló esta cotización.')
            ->assertDontSee('<fieldset class="m-0 min-w-0 space-y-6 border-0 p-0" disabled>', false);
    }

    public function test_el_taller_no_puede_revisar_ni_responder_una_cancelada(): void
    {
        $quote = $this->cotizacion();
        $linea = $quote->lines()->firstOrFail();
        $this->cancelarComoCliente($quote);

        $this->actingAs($this->admin)->put(route('admin.quotes.update', $quote), [
            'status' => 'respondida', 'response' => 'Ya es tarde', 'lines' => [$linea->id => ['confirmed_price' => '500']],
        ])->assertNotFound();

        $guardada = Quote::withTrashed()->findOrFail($quote->id);
        $this->assertSame('cancelada', $guardada->status);
        $this->assertNull($guardada->response);
        $this->assertNull($linea->fresh()->confirmed_price);
    }

    public function test_el_taller_no_puede_poner_el_estado_cancelada_desde_el_formulario(): void
    {
        $quote = $this->cotizacion();

        $this->actingAs($this->admin)
            ->put(route('admin.quotes.update', $quote), ['status' => 'cancelada'])
            ->assertSessionHasErrors(['status' => 'El estado elegido no es válido.']);

        $this->assertSame('pendiente', $quote->fresh()->status);
        $this->assertFalse($quote->fresh()->trashed());
    }

    public function test_las_otras_cotizaciones_del_cliente_incluyen_las_canceladas(): void
    {
        $cancelada = $this->cotizacion();
        $this->cancelarComoCliente($cancelada);
        $actual = $this->cotizacion();

        $this->actingAs($this->admin)
            ->get(route('admin.quotes.show', $actual))
            ->assertOk()
            ->assertSee('Otras cotizaciones de este cliente')
            ->assertSee($cancelada->folio())
            ->assertSee('Cancelada');
    }

    public function test_las_canceladas_no_cuentan_como_pendientes_en_el_panel(): void
    {
        $this->cancelarComoCliente($this->cotizacion());
        $this->cotizacion();

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('1 pendiente')
            ->assertDontSee('2 pendientes');
    }

    // ---- Cuenta del cliente --------------------------------------------------------------------

    public function test_un_cliente_con_solo_cotizaciones_canceladas_no_puede_borrar_su_cuenta(): void
    {
        $this->cancelarComoCliente($this->cotizacion());

        $this->actingAs($this->cliente)
            ->from('/profile')
            ->delete('/profile', ['password' => 'password'])
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($this->cliente->fresh());
        $this->assertSame(1, Quote::withTrashed()->where('user_id', $this->cliente->id)->count());
    }
}
