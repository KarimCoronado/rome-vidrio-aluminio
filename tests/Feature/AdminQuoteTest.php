<?php

namespace Tests\Feature;

use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * El taller revisa las cotizaciones de todos los clientes: listado con filtros, detalle,
 * confirmación de precios, respuesta y estado.
 */
class AdminQuoteTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    /** Un cliente con nombre y correo fijos (sin dígitos) para poder buscarlo sin confundirlo con otro. */
    private function cliente(string $nombre, string $correo): User
    {
        return User::factory()->create(['name' => $nombre, 'email' => $correo]);
    }

    /**
     * Una cotización con un espejo de precio sugerido $450 × 2 piezas (subtotal $900)
     * y, si se pide, un mosquitero sin precio. Devuelve la cotización con sus líneas cargadas.
     */
    private function cotizacion(?User $cliente = null, bool $conAsesor = false, array $atributos = []): Quote
    {
        $quote = Quote::factory()->create($atributos + [
            'user_id' => ($cliente ?? User::factory()->create())->id,
            'total' => $conAsesor ? null : 900,
        ]);

        QuoteLine::factory()->create([
            'quote_id' => $quote->id, 'category' => 'espejos', 'material_name' => 'Espejo luna 4 mm', 'shape' => 'rectangulo',
            'width_cm' => 100, 'height_cm' => 100, 'quantity' => 2, 'calculation_method' => 'espejo',
            'auto_price' => 450, 'subtotal' => 900, 'notes' => 'Con orilla pulida',
        ]);

        if ($conAsesor) {
            QuoteLine::factory()->create(['quote_id' => $quote->id, 'category' => 'mosquiteros', 'notes' => 'Mosquitero para ventana corrediza']);
        }

        return $quote->load('lines');
    }

    // ---- Acceso -------------------------------------------------------------------------------

    public function test_un_visitante_es_enviado_a_iniciar_sesion(): void
    {
        $quote = $this->cotizacion();

        $this->get(route('admin.quotes.index'))->assertRedirect(route('login'));
        $this->get(route('admin.quotes.show', $quote))->assertRedirect(route('login'));
        $this->put(route('admin.quotes.update', $quote), ['status' => 'respondida', 'response' => 'Hola'])->assertRedirect(route('login'));

        $this->assertSame('pendiente', $quote->fresh()->status);
    }

    public function test_un_cliente_no_puede_entrar_al_panel_de_cotizaciones_ni_siquiera_a_la_suya(): void
    {
        $cliente = User::factory()->create();
        $suya = $this->cotizacion($cliente);

        $this->actingAs($cliente);

        $this->get(route('admin.quotes.index'))->assertForbidden();
        $this->get(route('admin.quotes.show', $suya))->assertForbidden();
        $this->put(route('admin.quotes.update', $suya), [
            'status' => 'respondida', 'response' => 'Me respondo solo', 'lines' => [$suya->lines->first()->id => ['confirmed_price' => '60']],
        ])->assertForbidden();

        $suya->refresh();
        $this->assertSame('pendiente', $suya->status);
        $this->assertNull($suya->response);
        $this->assertNull($suya->lines->first()->confirmed_price);
    }

    public function test_el_taller_no_puede_borrar_cotizaciones_desde_su_panel(): void
    {
        $quote = $this->cotizacion();

        $this->actingAs($this->admin)->delete('/admin/cotizaciones/'.$quote->id)->assertStatus(405);

        $this->assertNotNull($quote->fresh());
    }

    // ---- Listado ------------------------------------------------------------------------------

    public function test_el_admin_ve_las_cotizaciones_de_todos_los_clientes(): void
    {
        $ana = $this->cotizacion($this->cliente('Ana Prueba', 'ana.prueba@example.com'));
        $beto = $this->cotizacion($this->cliente('Beto Prueba', 'beto.prueba@example.com'), conAsesor: true);

        $this->actingAs($this->admin)
            ->get(route('admin.quotes.index'))
            ->assertOk()
            ->assertSee('Cotizaciones de clientes')
            ->assertSee($ana->folio())
            ->assertSee($beto->folio())
            ->assertSee('Ana Prueba')
            ->assertSee('ana.prueba@example.com')
            ->assertSee('Beto Prueba')
            ->assertSee('$900.00')
            ->assertSee('Por confirmar')
            ->assertSee('2 productos')
            ->assertSee('1 producto')
            ->assertSee(route('admin.quotes.show', $ana), false);
    }

    public function test_el_listado_vacio_avisa_que_todavia_no_hay_cotizaciones(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.quotes.index'))
            ->assertOk()
            ->assertSee('Todavía no hay cotizaciones');
    }

    public function test_el_listado_se_filtra_por_estado(): void
    {
        $pendiente = $this->cotizacion($this->cliente('Ana Prueba', 'ana.prueba@example.com'));
        $respondida = $this->cotizacion($this->cliente('Beto Prueba', 'beto.prueba@example.com'), atributos: ['status' => 'respondida']);

        $this->actingAs($this->admin)
            ->get(route('admin.quotes.index', ['estado' => 'respondida']))
            ->assertOk()
            ->assertSee($respondida->folio())
            ->assertDontSee($pendiente->folio());

        $this->actingAs($this->admin)
            ->get(route('admin.quotes.index', ['estado' => 'pendiente']))
            ->assertOk()
            ->assertSee($pendiente->folio())
            ->assertDontSee($respondida->folio());
    }

    public function test_un_estado_que_no_existe_se_ignora_y_se_muestra_todo(): void
    {
        $pendiente = $this->cotizacion();
        $respondida = $this->cotizacion(atributos: ['status' => 'respondida']);

        $this->actingAs($this->admin)
            ->get(route('admin.quotes.index', ['estado' => 'archivada']))
            ->assertOk()
            ->assertSee($pendiente->folio())
            ->assertSee($respondida->folio());
    }

    public function test_el_listado_muestra_cuantas_hay_de_cada_estado(): void
    {
        $this->cotizacion();
        $this->cotizacion();
        $this->cotizacion(atributos: ['status' => 'respondida']);

        $this->actingAs($this->admin)
            ->get(route('admin.quotes.index'))
            ->assertViewHas('conteos', ['pendiente' => 2, 'respondida' => 1, 'cancelada' => 0]);
    }

    public function test_se_busca_por_nombre_correo_o_folio(): void
    {
        $ana = $this->cotizacion($this->cliente('Ana Prueba', 'ana.prueba@example.com'));
        $beto = $this->cotizacion($this->cliente('Beto Prueba', 'beto.prueba@example.com'));

        foreach (['Ana', 'ana.prueba@', $ana->folio(), strtolower($ana->folio()), (string) $ana->id] as $busqueda) {
            $this->actingAs($this->admin)
                ->get(route('admin.quotes.index', ['buscar' => $busqueda]))
                ->assertOk()
                ->assertSee($ana->folio())
                ->assertDontSee($beto->folio());
        }

        $this->actingAs($this->admin)
            ->get(route('admin.quotes.index', ['buscar' => 'Beto']))
            ->assertOk()
            ->assertSee($beto->folio())
            ->assertDontSee($ana->folio());
    }

    public function test_una_busqueda_sin_resultados_lo_dice(): void
    {
        $this->cotizacion($this->cliente('Ana Prueba', 'ana.prueba@example.com'));

        $this->actingAs($this->admin)
            ->get(route('admin.quotes.index', ['buscar' => 'nadie con ese nombre']))
            ->assertOk()
            ->assertSee('Ninguna cotización coincide con ese filtro');
    }

    public function test_la_busqueda_y_el_estado_se_combinan(): void
    {
        $ana = $this->cliente('Ana Prueba', 'ana.prueba@example.com');
        $pendiente = $this->cotizacion($ana);
        $respondida = $this->cotizacion($ana, atributos: ['status' => 'respondida']);

        $this->actingAs($this->admin)
            ->get(route('admin.quotes.index', ['buscar' => 'Ana', 'estado' => 'respondida']))
            ->assertOk()
            ->assertSee($respondida->folio())
            ->assertDontSee($pendiente->folio());
    }

    public function test_el_listado_pagina_de_10_en_10_sin_consultas_de_mas(): void
    {
        // Cada cotización es de un cliente distinto: si el listado cargara el cliente de una en una,
        // Laravel lanzaría una excepción (preventLazyLoading) y esta prueba fallaría.
        Quote::factory()->count(12)->create();

        $this->actingAs($this->admin)
            ->get(route('admin.quotes.index'))
            ->assertOk()
            ->assertViewHas('quotes', fn ($quotes) => $quotes->count() === 10 && $quotes->total() === 12);

        $this->actingAs($this->admin)
            ->get(route('admin.quotes.index', ['page' => 2]))
            ->assertOk()
            ->assertViewHas('quotes', fn ($quotes) => $quotes->count() === 2);
    }

    public function test_las_mas_recientes_van_primero(): void
    {
        $vieja = $this->cotizacion();
        $vieja->forceFill(['created_at' => now()->subDays(3)])->save();
        $nueva = $this->cotizacion();

        $this->actingAs($this->admin)
            ->get(route('admin.quotes.index'))
            ->assertSeeInOrder([$nueva->folio(), $vieja->folio()]);
    }

    // ---- Detalle ------------------------------------------------------------------------------

    public function test_el_detalle_muestra_al_cliente_sus_productos_y_el_formulario_de_revision(): void
    {
        $ana = $this->cliente('Ana Prueba', 'ana.prueba@example.com');
        $quote = $this->cotizacion($ana, conAsesor: true, atributos: ['notes' => 'Entregar en planta alta']);
        $anterior = $this->cotizacion($ana);
        $ajena = $this->cotizacion($this->cliente('Beto Prueba', 'beto.prueba@example.com'));
        $linea = $quote->lines->first();

        $this->actingAs($this->admin)
            ->get(route('admin.quotes.show', $quote))
            ->assertOk()
            ->assertSee('Cotización '.$quote->folio())
            ->assertSee('Ana Prueba')
            ->assertSee('mailto:ana.prueba@example.com', false)
            ->assertSee('Entregar en planta alta')
            ->assertSee('Espejo luna 4 mm')
            ->assertSee('100 × 100 cm')
            ->assertSee('Con orilla pulida')
            ->assertSee('Mosquiteros')
            ->assertSee('Precio sugerido por el sistema: $450.00')
            ->assertSee('Este producto no tiene precio automático')
            ->assertSeeText('Subtotal guardado (2 piezas): $900.00')
            ->assertSee('Guardar cambios')
            ->assertSee('name="lines['.$linea->id.'][confirmed_price]"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('Otras cotizaciones de este cliente')
            ->assertSee($anterior->folio())
            ->assertDontSee($ajena->folio());
    }

    public function test_el_detalle_nunca_ofrece_eliminar(): void
    {
        $quote = $this->cotizacion();

        $this->actingAs($this->admin)
            ->get(route('admin.quotes.show', $quote))
            ->assertOk()
            ->assertDontSee('Eliminar');
    }

    public function test_el_detalle_de_una_cotizacion_que_no_existe_da_404(): void
    {
        $this->actingAs($this->admin)->get('/admin/cotizaciones/9999')->assertNotFound();
    }

    public function test_el_detalle_muestra_el_precio_ya_confirmado_y_la_respuesta_guardada(): void
    {
        $quote = $this->cotizacion(atributos: ['status' => 'respondida', 'response' => 'Podemos instalarlo el viernes.']);
        $quote->lines->first()->update(['confirmed_price' => 500, 'subtotal' => 1000]);

        $this->actingAs($this->admin)
            ->get(route('admin.quotes.show', $quote))
            ->assertOk()
            ->assertSee('value="500.00"', false)
            ->assertSee('Podemos instalarlo el viernes.');
    }

    // ---- Revisar: precios, respuesta y estado -------------------------------------------------

    public function test_confirmar_precios_y_responder_guarda_todo_y_recalcula_el_total(): void
    {
        $quote = $this->cotizacion(conAsesor: true);
        [$espejo, $mosquitero] = $quote->lines->all();

        $respuesta = $this->actingAs($this->admin)->put(route('admin.quotes.update', $quote), [
            'status' => 'respondida',
            'response' => 'Listo, el mosquitero lo instalamos con el espejo.',
            'lines' => [
                $espejo->id => ['confirmed_price' => '500'],
                $mosquitero->id => ['confirmed_price' => '300.50'],
            ],
        ]);

        $respuesta->assertRedirect(route('admin.quotes.show', $quote))->assertSessionHas('status', 'cotizacion-actualizada');

        $quote->refresh();
        $this->assertSame('respondida', $quote->status);
        $this->assertSame('Listo, el mosquitero lo instalamos con el espejo.', $quote->response);
        $this->assertSame('1300.50', $quote->total);

        $espejo->refresh();
        $mosquitero->refresh();
        $this->assertSame('500.00', $espejo->confirmed_price);
        $this->assertSame('1000.00', $espejo->subtotal);
        $this->assertSame('450.00', $espejo->auto_price);
        $this->assertSame('300.50', $mosquitero->confirmed_price);
        $this->assertSame('300.50', $mosquitero->subtotal);
    }

    public function test_si_falta_el_precio_de_algun_producto_el_total_sigue_por_confirmar(): void
    {
        $quote = $this->cotizacion(conAsesor: true);
        $espejo = $quote->lines->first();

        $this->actingAs($this->admin)->put(route('admin.quotes.update', $quote), [
            'status' => 'pendiente',
            'lines' => [$espejo->id => ['confirmed_price' => '500']],
        ])->assertRedirect(route('admin.quotes.show', $quote));

        $this->assertNull($quote->fresh()->total);
        $this->assertSame('1000.00', $espejo->fresh()->subtotal);
    }

    public function test_dejar_vacio_un_precio_confirmado_vuelve_al_sugerido(): void
    {
        $quote = $this->cotizacion();
        $espejo = $quote->lines->first();
        $espejo->update(['confirmed_price' => 500, 'subtotal' => 1000]);
        $quote->forceFill(['total' => 1000])->save();

        $this->actingAs($this->admin)->put(route('admin.quotes.update', $quote), [
            'status' => 'pendiente',
            'lines' => [$espejo->id => ['confirmed_price' => '']],
        ])->assertRedirect();

        $espejo->refresh();
        $this->assertNull($espejo->confirmed_price);
        $this->assertSame('900.00', $espejo->subtotal);
        $this->assertSame('900.00', $quote->fresh()->total);
    }

    public function test_un_producto_que_no_viene_en_el_formulario_conserva_su_precio(): void
    {
        $quote = $this->cotizacion(conAsesor: true);
        [$espejo, $mosquitero] = $quote->lines->all();
        $mosquitero->update(['confirmed_price' => 100, 'subtotal' => 100]);

        $this->actingAs($this->admin)->put(route('admin.quotes.update', $quote), [
            'status' => 'pendiente',
            'lines' => [$espejo->id => ['confirmed_price' => '500']],
        ])->assertRedirect();

        $this->assertSame('100.00', $mosquitero->fresh()->subtotal);
        $this->assertSame('1100.00', $quote->fresh()->total);
    }

    public function test_los_centavos_se_suman_sin_errores_de_redondeo(): void
    {
        $quote = $this->cotizacion();
        $espejo = $quote->lines->first();
        $espejo->update(['quantity' => 3]);

        $this->actingAs($this->admin)->put(route('admin.quotes.update', $quote), [
            'status' => 'pendiente',
            'lines' => [$espejo->id => ['confirmed_price' => '70.10']],
        ])->assertSessionHasNoErrors()->assertRedirect();

        // 70.10 × 3 con decimales binarios daría 210.29999999999998: en centavos enteros son exactamente $210.30.
        $this->assertSame('210.30', $espejo->fresh()->subtotal);
        $this->assertSame('210.30', $quote->fresh()->total);
    }

    public function test_el_precio_minimo_exacto_es_valido(): void
    {
        $quote = $this->cotizacion();
        $espejo = $quote->lines->first();

        $this->actingAs($this->admin)->put(route('admin.quotes.update', $quote), [
            'status' => 'pendiente',
            'lines' => [$espejo->id => ['confirmed_price' => (string) config('precios.precio_minimo')]],
        ])->assertSessionHasNoErrors();

        $this->assertSame('50.00', $espejo->fresh()->confirmed_price);
    }

    public function test_la_respuesta_se_guarda_sin_espacios_de_mas(): void
    {
        $quote = $this->cotizacion();

        $this->actingAs($this->admin)->put(route('admin.quotes.update', $quote), [
            'status' => 'respondida', 'response' => "  Hola, ya revisamos tu pedido.  \n",
        ])->assertRedirect();

        $this->assertSame('Hola, ya revisamos tu pedido.', $quote->fresh()->response);
    }

    public function test_se_puede_regresar_una_cotizacion_a_pendiente_sin_respuesta(): void
    {
        $quote = $this->cotizacion(atributos: ['status' => 'respondida', 'response' => 'Antes respondida']);

        $this->actingAs($this->admin)->put(route('admin.quotes.update', $quote), [
            'status' => 'pendiente', 'response' => '',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $quote->refresh();
        $this->assertSame('pendiente', $quote->status);
        $this->assertNull($quote->response);
    }

    public function test_el_formulario_no_puede_cambiar_el_cliente_ni_el_total_ni_otra_cotizacion(): void
    {
        $quote = $this->cotizacion();
        $ajena = $this->cotizacion();
        $otraLinea = $ajena->lines->first();
        $duenio = $quote->user_id;

        $this->actingAs($this->admin)->put(route('admin.quotes.update', $quote), [
            'status' => 'pendiente',
            'user_id' => $this->admin->id,
            'total' => '1',
            'lines' => [
                // El identificador de una línea de otra cotización se ignora.
                $otraLinea->id => ['confirmed_price' => '999'],
            ],
        ])->assertRedirect();

        $quote->refresh();
        $this->assertSame($duenio, $quote->user_id);
        $this->assertSame('900.00', $quote->total);
        $this->assertNull($otraLinea->fresh()->confirmed_price);
        $this->assertSame('900.00', $ajena->fresh()->total);
    }

    // ---- Revisar: validación ------------------------------------------------------------------

    /** @return array<string, array{0: string}> */
    public static function preciosInvalidos(): array
    {
        return [
            'menor al mínimo' => ['49.99'],
            'cero' => ['0'],
            'negativo' => ['-100'],
            'texto' => ['abc'],
            'tres decimales' => ['100.123'],
            'demasiado alto' => ['1000000'],
        ];
    }

    #[DataProvider('preciosInvalidos')]
    public function test_un_precio_invalido_se_rechaza_y_no_se_guarda_nada(string $precio): void
    {
        $quote = $this->cotizacion();
        $espejo = $quote->lines->first();

        $this->actingAs($this->admin)->put(route('admin.quotes.update', $quote), [
            'status' => 'respondida',
            'response' => 'Esto no debe guardarse',
            'lines' => [$espejo->id => ['confirmed_price' => $precio]],
        ])->assertSessionHasErrors("lines.{$espejo->id}.confirmed_price");

        $quote->refresh();
        $this->assertSame('pendiente', $quote->status);
        $this->assertNull($quote->response);
        $this->assertSame('900.00', $quote->total);
        $this->assertNull($espejo->fresh()->confirmed_price);
    }

    public function test_el_mensaje_de_precio_minimo_dice_cuanto_es(): void
    {
        $quote = $this->cotizacion();
        $espejo = $quote->lines->first();

        $this->actingAs($this->admin)
            ->put(route('admin.quotes.update', $quote), ['status' => 'pendiente', 'lines' => [$espejo->id => ['confirmed_price' => '10']]])
            ->assertSessionHasErrors(["lines.{$espejo->id}.confirmed_price" => 'El precio mínimo por pieza es $50.']);
    }

    public function test_para_responder_hay_que_escribir_la_respuesta(): void
    {
        $quote = $this->cotizacion();

        foreach ([null, '', '   '] as $vacia) {
            $this->actingAs($this->admin)
                ->put(route('admin.quotes.update', $quote), ['status' => 'respondida', 'response' => $vacia])
                ->assertSessionHasErrors(['response' => 'Escribe la respuesta para el cliente antes de marcar la cotización como respondida.']);
        }

        $this->assertSame('pendiente', $quote->fresh()->status);
    }

    public function test_el_estado_es_obligatorio_y_debe_existir(): void
    {
        $quote = $this->cotizacion();

        $this->actingAs($this->admin)
            ->put(route('admin.quotes.update', $quote), ['response' => 'Hola'])
            ->assertSessionHasErrors(['status' => 'Elige el estado de la cotización.']);

        $this->actingAs($this->admin)
            ->put(route('admin.quotes.update', $quote), ['status' => 'archivada', 'response' => 'Hola'])
            ->assertSessionHasErrors(['status' => 'El estado elegido no es válido.']);

        $this->assertSame('pendiente', $quote->fresh()->status);
    }

    public function test_la_respuesta_no_puede_pasar_de_2000_caracteres(): void
    {
        $quote = $this->cotizacion();

        $this->actingAs($this->admin)
            ->put(route('admin.quotes.update', $quote), ['status' => 'respondida', 'response' => str_repeat('a', 2001)])
            ->assertSessionHasErrors('response');

        $this->actingAs($this->admin)
            ->put(route('admin.quotes.update', $quote), ['status' => 'respondida', 'response' => str_repeat('a', 2000)])
            ->assertSessionHasNoErrors();

        $this->assertSame('respondida', $quote->fresh()->status);
    }

    public function test_si_la_revision_falla_el_formulario_conserva_lo_capturado(): void
    {
        $quote = $this->cotizacion();
        $espejo = $quote->lines->first();
        $url = route('admin.quotes.show', $quote);

        $this->actingAs($this->admin)
            ->from($url)
            ->followingRedirects()
            ->put(route('admin.quotes.update', $quote), [
                'status' => 'respondida',
                'response' => '',
                'lines' => [$espejo->id => ['confirmed_price' => '12']],
            ])
            ->assertOk()
            ->assertSee('Revisa los campos marcados en rojo')
            // El texto fijo de ayuda también dice «El precio mínimo...», así que se busca dentro del mensaje de error en rojo.
            ->assertSee('text-red-700">El precio mínimo por pieza es $50.</p>', false)
            ->assertSee('text-red-700">Escribe la respuesta para el cliente', false)
            ->assertSee('value="12"', false);
    }

    // ---- Lo que ve el cliente ---------------------------------------------------------------

    public function test_el_cliente_ve_en_su_cuenta_el_precio_confirmado_y_la_respuesta(): void
    {
        $cliente = User::factory()->create();
        $quote = $this->cotizacion($cliente);
        $espejo = $quote->lines->first();

        $this->actingAs($this->admin)->put(route('admin.quotes.update', $quote), [
            'status' => 'respondida',
            'response' => 'Podemos instalarlo el viernes.',
            'lines' => [$espejo->id => ['confirmed_price' => '500']],
        ])->assertRedirect();

        $this->actingAs($cliente)
            ->get(route('quotes.show', $quote))
            ->assertOk()
            ->assertSee('Respondida')
            ->assertSee('Respuesta del taller')
            ->assertSee('Podemos instalarlo el viernes.')
            ->assertSee('$500.00 por pieza')
            ->assertSee('(confirmado por el taller)')
            ->assertSee('$1,000.00');
    }

    public function test_una_cotizacion_respondida_ya_no_la_puede_borrar_el_cliente(): void
    {
        $cliente = User::factory()->create();
        $quote = $this->cotizacion($cliente);

        $this->actingAs($this->admin)->put(route('admin.quotes.update', $quote), ['status' => 'respondida', 'response' => 'Listo'])->assertRedirect();

        $this->actingAs($cliente)->delete(route('quotes.destroy', $quote))->assertForbidden();
        $this->assertNotNull($quote->fresh());
    }

    // ---- Accesos desde el panel -------------------------------------------------------------

    public function test_el_panel_del_admin_enlaza_al_listado_y_cuenta_las_pendientes(): void
    {
        $this->cotizacion();
        $this->cotizacion();
        $this->cotizacion(atributos: ['status' => 'respondida']);

        foreach ([route('dashboard'), route('admin.index')] as $url) {
            $this->actingAs($this->admin)
                ->get($url)
                ->assertOk()
                ->assertSee(route('admin.quotes.index'), false)
                ->assertSee('Administrar cotizaciones')
                ->assertSee('2 pendientes')
                ->assertDontSee('Muy pronto');
        }
    }

    public function test_sin_pendientes_la_tarjeta_no_muestra_etiqueta(): void
    {
        $this->cotizacion(atributos: ['status' => 'respondida']);

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Administrar cotizaciones')
            ->assertDontSee('0 pendientes');
    }

    public function test_una_sola_pendiente_se_dice_en_singular(): void
    {
        $this->cotizacion();

        $this->actingAs($this->admin)->get(route('dashboard'))->assertSee('1 pendiente')->assertDontSee('1 pendientes');
    }

    public function test_la_barra_del_admin_trae_el_enlace_a_cotizaciones_y_la_del_cliente_no(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.materials.index'))
            ->assertOk()
            ->assertSee('aria-label="Mi cuenta"', false)
            ->assertSee(route('admin.quotes.index'), false);

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('admin.quotes.index'), false);
    }
}
