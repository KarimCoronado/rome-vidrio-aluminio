<?php

namespace Tests\Feature;

use App\Mail\CotizacionNueva;
use App\Mail\CotizacionRecibida;
use App\Mail\CotizacionRespondida;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\Concerns\ConCatalogoDePrueba;
use Tests\TestCase;

/**
 * Los correos que acompañan a una cotización: confirmación al cliente, aviso al taller y respuesta del taller.
 */
class CorreosDeCotizacionTest extends TestCase
{
    use ConCatalogoDePrueba;
    use RefreshDatabase;

    private User $cliente;

    protected function setUp(): void
    {
        parent::setUp();

        $this->crearCatalogoDePrueba();
        $this->cliente = User::factory()->create(['name' => 'Ana Prueba', 'email' => 'ana.prueba@example.com']);

        Mail::fake();
    }

    /** Una cotización pendiente con un espejo (precio sugerido) y un mosquitero (sin precio). */
    private function cotizacion(array $atributos = []): Quote
    {
        $quote = Quote::factory()->for($this->cliente)->create($atributos + ['notes' => 'Entregar en planta alta', 'total' => null]);

        QuoteLine::factory()->create([
            'quote_id' => $quote->id, 'category' => 'espejos', 'material_name' => 'Espejo luna 4 mm', 'shape' => 'rectangulo',
            'width_cm' => 100, 'height_cm' => 100, 'quantity' => 2, 'calculation_method' => 'espejo',
            'auto_price' => 450, 'subtotal' => 900, 'notes' => 'Con orilla pulida',
        ]);
        QuoteLine::factory()->create(['quote_id' => $quote->id, 'category' => 'mosquiteros', 'notes' => 'Mosquitero para ventana corrediza']);

        return $quote;
    }

    // ---- Al mandar la cotización ----------------------------------------------------------------

    public function test_al_mandar_una_cotizacion_se_avisa_al_cliente_y_al_taller(): void
    {
        $this->actingAs($this->cliente)
            ->post(route('quotes.store'), ['lines' => [$this->lineaDeEspejo()]])
            ->assertRedirect();

        $quote = Quote::firstOrFail();

        Mail::assertQueued(CotizacionRecibida::class, fn ($mail) => $mail->hasTo('ana.prueba@example.com') && $mail->quote->is($quote));
        Mail::assertQueued(CotizacionNueva::class, fn ($mail) => $mail->hasTo(config('negocio.correo'))
            && $mail->hasReplyTo('ana.prueba@example.com')
            && $mail->quote->is($quote));
        Mail::assertQueuedCount(2);
    }

    public function test_una_cotizacion_invalida_no_manda_ningun_correo(): void
    {
        $this->actingAs($this->cliente)
            ->post(route('quotes.store'), ['lines' => [$this->lineaDeEspejo(['width_cm' => 5])]])
            ->assertSessionHasErrors('lines.0.width_cm');

        Mail::assertNothingQueued();
        Mail::assertNothingSent();
    }

    public function test_si_el_correo_falla_la_cotizacion_se_guarda_igual(): void
    {
        // El servidor de correo "se cae": las dos llamadas a Mail::to lanzan un error.
        Mail::shouldReceive('to')->twice()->andThrow(new RuntimeException('SMTP caído'));

        $this->actingAs($this->cliente)
            ->post(route('quotes.store'), ['lines' => [$this->lineaDeEspejo()]])
            ->assertRedirect(route('quotes.show', Quote::firstOrFail()))
            ->assertSessionHas('status', 'cotizacion-enviada');

        $this->assertSame(1, Quote::count());
        $this->assertSame(1, QuoteLine::count());
    }

    // ---- Contenido de cada correo ---------------------------------------------------------------

    public function test_el_correo_al_cliente_resume_la_cotizacion(): void
    {
        $quote = $this->cotizacion();

        $correo = new CotizacionRecibida($quote);

        $correo->assertHasSubject("Recibimos tu cotización {$quote->folio()}");
        $correo->assertSeeInHtml('Hola, Ana:');
        $correo->assertSeeInHtml($quote->folio());
        $correo->assertSeeInHtml('Espejos');
        $correo->assertSeeInHtml('2 piezas');
        $correo->assertSeeInHtml('Espejo luna 4 mm');
        $correo->assertSeeInHtml('Medidas: 100 × 100 cm');
        $correo->assertSeeInHtml('$450.00 por pieza (precio sugerido)');
        $correo->assertSeeInHtml('$900.00');
        $correo->assertSeeInHtml('Mosquiteros');
        $correo->assertSeeInHtml('El taller te dará el precio de este producto.');
        $correo->assertSeeInHtml('por confirmar');
        $correo->assertSeeInHtml('Entregar en planta alta');
        $correo->assertSeeInHtml(route('quotes.show', $quote), false);
        $correo->assertSeeInHtml(config('negocio.whatsapp_url'), false);
        $correo->assertSeeInHtml(config('negocio.cotizacion.aviso_precios'));
    }

    public function test_el_correo_al_cliente_tambien_trae_version_en_texto(): void
    {
        $quote = $this->cotizacion();

        $correo = new CotizacionRecibida($quote);

        $correo->assertSeeInText('Hola, Ana:');
        $correo->assertSeeInText($quote->folio());
        $correo->assertSeeInText('Espejo luna 4 mm');
        $correo->assertSeeInText('$450.00 por pieza (precio sugerido) - subtotal $900.00');
        $correo->assertSeeInText('Total: por confirmar');
        $correo->assertSeeInText(route('quotes.show', $quote));
    }

    public function test_con_todos_los_precios_el_correo_muestra_el_total(): void
    {
        $quote = $this->cotizacion(['total' => 900]);
        QuoteLine::where('quote_id', $quote->id)->where('category', 'mosquiteros')->delete();

        $correo = new CotizacionRecibida($quote->fresh());

        $correo->assertSeeInHtml('Total:');
        $correo->assertSeeInHtml('$900.00');
        $correo->assertDontSeeInHtml('por confirmar');
    }

    public function test_el_correo_al_taller_dice_quien_pidio_y_lleva_al_panel(): void
    {
        $quote = $this->cotizacion();

        $correo = new CotizacionNueva($quote);

        $correo->assertHasSubject("Nueva cotización {$quote->folio()} de Ana Prueba");
        $correo->assertHasReplyTo('ana.prueba@example.com');
        $correo->assertSeeInHtml('Ana Prueba');
        $correo->assertSeeInHtml('ana.prueba@example.com');
        $correo->assertSeeInHtml($quote->folio());
        $correo->assertSeeInHtml('Espejo luna 4 mm');
        $correo->assertSeeInHtml('Entregar en planta alta');
        $correo->assertSeeInHtml(route('admin.quotes.show', $quote), false);
        $correo->assertSeeInText('Revisar en el panel');
    }

    public function test_el_correo_de_respuesta_trae_el_mensaje_y_los_precios_confirmados(): void
    {
        $quote = $this->cotizacion(['status' => 'respondida', 'response' => "Podemos instalarlo el viernes.\nNos confirmas por WhatsApp.", 'total' => 1000]);
        QuoteLine::where('quote_id', $quote->id)->where('category', 'espejos')->update(['confirmed_price' => 500, 'subtotal' => 1000]);
        QuoteLine::where('quote_id', $quote->id)->where('category', 'mosquiteros')->delete();

        $correo = new CotizacionRespondida($quote->fresh());

        $correo->assertHasSubject("El taller respondió tu cotización {$quote->folio()}");
        $correo->assertSeeInHtml('Hola, Ana:');
        $correo->assertSeeInHtml('Mensaje del taller');
        $correo->assertSeeInHtml('Podemos instalarlo el viernes.');
        $correo->assertSeeInHtml('Nos confirmas por WhatsApp.');
        $correo->assertSeeInHtml('$500.00 por pieza (confirmado por el taller)');
        $correo->assertSeeInHtml('$1,000.00');
        $correo->assertSeeInHtml(route('quotes.show', $quote), false);
        $correo->assertSeeInText('Mensaje del taller:');
        $correo->assertSeeInText('Podemos instalarlo el viernes.');
    }

    public function test_el_texto_que_escribe_el_taller_no_puede_meter_html_en_el_correo(): void
    {
        $quote = $this->cotizacion(['status' => 'respondida', 'response' => '<script>alert(1)</script> Listo']);

        $correo = new CotizacionRespondida($quote);

        $correo->assertDontSeeInHtml('<script>alert(1)</script>', false);
        $correo->assertSeeInHtml('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_las_notas_del_cliente_tampoco_pueden_meter_html_en_el_correo_del_taller(): void
    {
        $quote = $this->cotizacion(['notes' => '<img src=x onerror=alert(1)>']);

        $correo = new CotizacionNueva($quote);

        $correo->assertDontSeeInHtml('<img src=x onerror=alert(1)>', false);
        $correo->assertSeeInHtml('&lt;img src=x onerror=alert(1)&gt;', false);
    }

    // ---- Cuando el taller responde --------------------------------------------------------------

    public function test_al_marcar_respondida_se_avisa_al_cliente(): void
    {
        $quote = $this->cotizacion();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.quotes.update', $quote), [
            'status' => 'respondida', 'response' => 'Listo, ya revisamos tu pedido.',
        ])->assertRedirect(route('admin.quotes.show', $quote));

        Mail::assertQueued(CotizacionRespondida::class, fn ($mail) => $mail->hasTo('ana.prueba@example.com') && $mail->quote->is($quote));
        Mail::assertQueuedCount(1);
    }

    public function test_guardar_como_pendiente_no_avisa_al_cliente(): void
    {
        $quote = $this->cotizacion();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.quotes.update', $quote), ['status' => 'pendiente', 'response' => 'Borrador'])->assertRedirect();

        Mail::assertNothingQueued();
    }

    public function test_corregir_una_cotizacion_ya_respondida_no_vuelve_a_mandar_el_correo(): void
    {
        $quote = $this->cotizacion();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.quotes.update', $quote), ['status' => 'respondida', 'response' => 'Primera respuesta'])->assertRedirect();
        $this->actingAs($admin)->put(route('admin.quotes.update', $quote), ['status' => 'respondida', 'response' => 'Respuesta corregida'])->assertRedirect();

        Mail::assertQueued(CotizacionRespondida::class, 1);
        $this->assertSame('Respuesta corregida', $quote->fresh()->response);
    }

    public function test_un_cliente_no_puede_disparar_el_correo_de_respuesta(): void
    {
        $quote = $this->cotizacion();

        $this->actingAs($this->cliente)
            ->put(route('admin.quotes.update', $quote), ['status' => 'respondida', 'response' => 'Me respondo solo'])
            ->assertForbidden();

        Mail::assertNothingQueued();
        $this->assertSame('pendiente', $quote->fresh()->status);
    }

    public function test_un_visitante_tampoco_puede_disparar_el_correo_de_respuesta(): void
    {
        $quote = $this->cotizacion();

        $this->put(route('admin.quotes.update', $quote), ['status' => 'respondida', 'response' => 'Sin sesión'])
            ->assertRedirect(route('login'));

        Mail::assertNothingQueued();
        $this->assertSame('pendiente', $quote->fresh()->status);
    }

    public function test_si_la_revision_no_pasa_la_validacion_no_se_manda_correo(): void
    {
        $quote = $this->cotizacion();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('admin.quotes.update', $quote), ['status' => 'respondida', 'response' => ''])
            ->assertSessionHasErrors('response');

        Mail::assertNothingQueued();
    }

    public function test_si_el_correo_de_respuesta_falla_la_respuesta_se_guarda_igual(): void
    {
        $quote = $this->cotizacion();
        $admin = User::factory()->admin()->create();
        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('SMTP caído'));

        $this->actingAs($admin)
            ->put(route('admin.quotes.update', $quote), ['status' => 'respondida', 'response' => 'Listo'])
            ->assertRedirect(route('admin.quotes.show', $quote))
            ->assertSessionHas('status', 'cotizacion-actualizada');

        $this->assertSame('respondida', $quote->fresh()->status);
    }
}
