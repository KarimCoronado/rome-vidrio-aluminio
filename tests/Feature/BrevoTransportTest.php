<?php

namespace Tests\Feature;

use App\Mail\Transport\BrevoTransport;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Services\AvisosDeCotizacion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\HtmlString;
use InvalidArgumentException;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

/**
 * Railway bloquea el correo por SMTP, así que en producción los correos salen por la API HTTPS de Brevo.
 * Las pruebas simulan esa API con Http::fake: no se envía nada ni hace falta una cuenta.
 */
class BrevoTransportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // El mailer "brevo" se define en config/mail.php; aquí solo se pone la clave y un remitente conocido.
        config([
            'mail.mailers.brevo.key' => 'clave-de-prueba',
            'mail.from' => ['address' => 'taller@example.com', 'name' => 'Taller ROME'],
        ]);
    }

    private function respuestaExitosa(): void
    {
        Http::fake([BrevoTransport::ENDPOINT => Http::response(['messageId' => '<202612061200.1@smtp-relay.mailin.fr>'], 201)]);
    }

    private function enviarPrueba(): void
    {
        Mail::mailer('brevo')->send(['html' => new HtmlString('<p>Hola</p>'), 'text' => new HtmlString('Hola')], [], function ($mensaje) {
            $mensaje->to('ana@example.com')->subject('Prueba');
        });
    }

    public function test_el_mailer_brevo_usa_el_transporte_de_la_api(): void
    {
        config(['mail.default' => 'brevo']);

        $this->assertInstanceOf(BrevoTransport::class, Mail::mailer()->getSymfonyTransport());
    }

    public function test_envia_el_correo_a_la_api_de_brevo_con_el_formato_que_espera(): void
    {
        $this->respuestaExitosa();

        Mail::mailer('brevo')->send(['html' => new HtmlString('<p>Hola Ana</p>'), 'text' => new HtmlString('Hola Ana')], [], function ($mensaje) {
            $mensaje->to('ana@example.com', 'Ana')
                ->cc('copia@example.com')
                ->replyTo('responder@example.com', 'Taller')
                ->subject('Tu cotización');
        });

        Http::assertSentCount(1);
        Http::assertSent(function (Request $peticion) {
            return $peticion->url() === BrevoTransport::ENDPOINT
                && $peticion->method() === 'POST'
                && $peticion->hasHeader('api-key', 'clave-de-prueba')
                && $peticion['sender'] === ['email' => 'taller@example.com', 'name' => 'Taller ROME']
                && $peticion['to'] === [['email' => 'ana@example.com', 'name' => 'Ana']]
                && $peticion['cc'] === [['email' => 'copia@example.com']]
                && $peticion['replyTo'] === ['email' => 'responder@example.com', 'name' => 'Taller']
                && $peticion['subject'] === 'Tu cotización'
                && $peticion['htmlContent'] === '<p>Hola Ana</p>'
                && $peticion['textContent'] === 'Hola Ana';
        });
    }

    public function test_adjunta_los_archivos_en_base64(): void
    {
        $this->respuestaExitosa();

        Mail::mailer('brevo')->send(['html' => new HtmlString('<p>Hola</p>')], [], function ($mensaje) {
            $mensaje->to('ana@example.com')->subject('Con adjunto')
                ->attachData('contenido del archivo', 'cotizacion.txt', ['mime' => 'text/plain']);
        });

        Http::assertSent(fn (Request $peticion) => $peticion['attachment'] === [
            ['name' => 'cotizacion.txt', 'content' => base64_encode('contenido del archivo')],
        ]);
    }

    public function test_un_rechazo_de_brevo_se_vuelve_un_error_con_el_motivo_de_la_api(): void
    {
        Http::fake([BrevoTransport::ENDPOINT => Http::response(['code' => 'invalid_parameter', 'message' => 'Sender is not valid'], 400)]);

        $this->expectException(TransportException::class);
        $this->expectExceptionMessageMatches('/Brevo.*400.*Sender is not valid/');

        $this->enviarPrueba();
    }

    public function test_un_fallo_de_conexion_se_vuelve_un_error_de_transporte(): void
    {
        Http::fake(fn () => throw new ConnectionException('cURL error 28: tiempo de espera agotado'));

        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('No se pudo conectar con Brevo');

        $this->enviarPrueba();
    }

    public function test_sin_clave_de_api_el_error_dice_que_variable_falta(): void
    {
        config(['mail.mailers.brevo.key' => null]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('BREVO_API_KEY');

        Mail::mailer('brevo');
    }

    public function test_los_correos_de_una_cotizacion_salen_por_brevo_al_cliente_y_al_taller(): void
    {
        config(['mail.default' => 'brevo', 'queue.default' => 'sync']);
        $this->respuestaExitosa();

        $quote = Quote::factory()->create();
        QuoteLine::factory()->for($quote)->create();

        app(AvisosDeCotizacion::class)->recibida($quote);

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $p) => $p['to'][0]['email'] === $quote->user->email && $p['htmlContent'] !== '' && $p['textContent'] !== '');
        Http::assertSent(fn (Request $p) => $p['to'][0]['email'] === config('negocio.correo') && $p['htmlContent'] !== '');
    }
}
