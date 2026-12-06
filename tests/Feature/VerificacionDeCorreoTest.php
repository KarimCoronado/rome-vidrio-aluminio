<?php

namespace Tests\Feature;

use App\Mail\BienvenidaCliente;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use RuntimeException;
use Tests\TestCase;

/**
 * Confirmación del correo al registrarse, correos de cuenta en español y bienvenida.
 */
class VerificacionDeCorreoTest extends TestCase
{
    use RefreshDatabase;

    private function enlaceDeVerificacion(User $usuario): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), ['id' => $usuario->id, 'hash' => sha1($usuario->email)]);
    }

    // ---- Quién puede entrar ---------------------------------------------------------------------

    public function test_los_usuarios_deben_confirmar_su_correo(): void
    {
        $this->assertInstanceOf(MustVerifyEmail::class, new User);
    }

    public function test_quien_no_confirmo_su_correo_es_enviado_a_confirmarlo(): void
    {
        $this->actingAs(User::factory()->unverified()->create());

        foreach ([route('dashboard'), route('quotes.index'), route('quotes.create')] as $url) {
            $this->get($url)->assertRedirect(route('verification.notice'));
        }

        $this->post(route('quotes.store'), ['lines' => []])->assertRedirect(route('verification.notice'));
    }

    public function test_quien_confirmo_su_correo_entra_con_normalidad(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('dashboard'))->assertOk();
        $this->get(route('quotes.index'))->assertOk();
        $this->get(route('quotes.create'))->assertOk();
    }

    public function test_un_administrador_sin_confirmar_tampoco_entra_al_panel(): void
    {
        $this->actingAs(User::factory()->admin()->unverified()->create());

        $this->get(route('admin.index'))->assertRedirect(route('verification.notice'));
        $this->get(route('admin.quotes.index'))->assertRedirect(route('verification.notice'));
    }

    public function test_la_pantalla_de_confirmacion_es_accesible_sin_haber_confirmado(): void
    {
        $this->actingAs(User::factory()->unverified()->create())->get(route('verification.notice'))->assertOk();
    }

    // ---- Registro -------------------------------------------------------------------------------

    public function test_al_registrarse_se_manda_el_correo_de_confirmacion(): void
    {
        Notification::fake();

        $this->post('/register', [
            'name' => 'Ana Prueba', 'email' => 'ana.prueba@example.com', 'password' => 'password', 'password_confirmation' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $usuario = User::where('email', 'ana.prueba@example.com')->firstOrFail();

        Notification::assertSentTo($usuario, VerifyEmail::class);
        $this->assertNull($usuario->email_verified_at);
        $this->assertFalse($usuario->isAdmin());
    }

    public function test_el_correo_de_confirmacion_esta_en_espanol_y_trae_el_enlace_firmado(): void
    {
        $usuario = User::factory()->unverified()->create(['name' => 'Ana Prueba']);

        $mensaje = (new VerifyEmail)->toMail($usuario);
        $html = (string) $mensaje->render();

        $this->assertSame('Confirma tu correo en '.config('negocio.nombre'), $mensaje->subject);
        $this->assertStringContainsString('Hola, Ana:', $html);
        $this->assertStringContainsString('Confirmar mi correo', $html);
        $this->assertStringContainsString('verify-email/'.$usuario->id.'/'.sha1($usuario->email), $html);
        $this->assertStringContainsString('signature=', $html);
        $this->assertStringContainsString('vence en 60 minutos', $html);
        $this->assertStringNotContainsString('Verify Email Address', $html);
        $this->assertStringNotContainsString('Regards', $html);
    }

    public function test_el_enlace_del_correo_confirma_la_cuenta(): void
    {
        $usuario = User::factory()->unverified()->create();

        $this->actingAs($usuario)->get($this->enlaceDeVerificacion($usuario))->assertRedirect(route('dashboard', absolute: false).'?verified=1');

        $this->assertTrue($usuario->fresh()->hasVerifiedEmail());
    }

    public function test_reenviar_el_correo_de_confirmacion_funciona(): void
    {
        Notification::fake();
        $usuario = User::factory()->unverified()->create();

        $this->actingAs($usuario)->post(route('verification.send'))->assertRedirect()->assertSessionHas('status', 'verification-link-sent');

        Notification::assertSentTo($usuario, VerifyEmail::class);
    }

    // ---- Restablecer contraseña -----------------------------------------------------------------

    public function test_el_correo_para_restablecer_la_contrasena_esta_en_espanol(): void
    {
        $usuario = User::factory()->create(['name' => 'Ana Prueba', 'email' => 'ana.prueba@example.com']);

        $mensaje = (new ResetPassword('token-de-prueba'))->toMail($usuario);
        $html = (string) $mensaje->render();

        $this->assertSame('Restablece tu contraseña de '.config('negocio.nombre'), $mensaje->subject);
        $this->assertStringContainsString('Hola, Ana:', $html);
        $this->assertStringContainsString('Elegir una contraseña nueva', $html);
        $this->assertStringContainsString('reset-password/token-de-prueba', $html);
        $this->assertStringContainsString('ana.prueba%40example.com', $html);
        $this->assertStringContainsString('minutos', $html);
        $this->assertStringNotContainsString('Reset Password', $html);
    }

    // ---- Bienvenida -----------------------------------------------------------------------------

    public function test_al_confirmar_el_correo_se_da_la_bienvenida(): void
    {
        Mail::fake();
        $usuario = User::factory()->unverified()->create(['name' => 'Ana Prueba']);

        $this->actingAs($usuario)->get($this->enlaceDeVerificacion($usuario))->assertRedirect();

        Mail::assertQueued(BienvenidaCliente::class, fn ($mail) => $mail->hasTo($usuario->email) && $mail->user->is($usuario));
        Mail::assertQueuedCount(1);
    }

    public function test_el_correo_de_bienvenida_invita_a_cotizar(): void
    {
        $usuario = User::factory()->create(['name' => 'Ana Prueba']);

        $correo = new BienvenidaCliente($usuario);

        $correo->assertHasSubject('Bienvenido a '.config('negocio.nombre'));
        $correo->assertSeeInHtml('Hola, Ana:');
        $correo->assertSeeInHtml('Tu correo quedó confirmado');
        $correo->assertSeeInHtml('Pedir una cotización');
        $correo->assertSeeInHtml(route('quotes.create'), false);
        $correo->assertSeeInText('Pedir una cotización: '.route('quotes.create'));
    }

    public function test_los_administradores_no_reciben_la_bienvenida(): void
    {
        Mail::fake();

        event(new Verified(User::factory()->admin()->create()));

        Mail::assertNothingQueued();
    }

    public function test_si_la_bienvenida_falla_la_cuenta_queda_confirmada_igual(): void
    {
        $usuario = User::factory()->unverified()->create();
        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('SMTP caído'));

        $this->actingAs($usuario)->get($this->enlaceDeVerificacion($usuario))->assertRedirect(route('dashboard', absolute: false).'?verified=1');

        $this->assertTrue($usuario->fresh()->hasVerifiedEmail());
    }
}
