<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Las pantallas de cuenta (registro, inicio de sesión, perfil, recuperación de contraseña) y sus mensajes
 * de validación vienen del paquete Breeze y de Laravel en inglés: aquí se comprueba que salen en español.
 */
class IdiomaTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_sitio_esta_en_espanol_por_defecto(): void
    {
        $this->assertSame('es', config('app.locale'));
        $this->assertSame('es', config('app.fallback_locale'));
    }

    public function test_inicio_de_sesion_registro_y_recuperacion_salen_en_espanol(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('Iniciar sesión')->assertSee('Correo electrónico')->assertSee('Contraseña')
            ->assertSee('Recordarme')->assertSee('¿Olvidaste tu contraseña?')
            ->assertDontSee('Remember me')->assertDontSee('Forgot your password?');

        $this->get('/register')->assertOk()
            ->assertSee('Registrarse')->assertSee('Confirmar contraseña')->assertSee('¿Ya tienes cuenta?')
            ->assertDontSee('Already registered?');

        $this->get('/forgot-password')->assertOk()
            ->assertSee('Enviar enlace para restablecer la contraseña')
            ->assertDontSee('Email Password Reset Link');
    }

    public function test_el_perfil_sale_en_espanol(): void
    {
        $this->actingAs(User::factory()->create())->get('/profile')->assertOk()
            ->assertSee('Información del perfil')->assertSee('Actualizar contraseña')->assertSee('Eliminar cuenta')
            ->assertDontSee('Delete Account')->assertDontSee('Update Password')->assertDontSee('Profile Information');
    }

    public function test_la_verificacion_de_correo_sale_en_espanol(): void
    {
        $this->actingAs(User::factory()->unverified()->create())->get('/verify-email')->assertOk()
            ->assertSee('Reenviar correo de verificación')
            ->assertDontSee('Resend Verification Email');
    }

    public function test_los_errores_de_registro_salen_en_espanol(): void
    {
        $this->post('/register', [])->assertSessionHasErrors([
            'name' => 'El campo nombre es obligatorio.',
            'email' => 'El campo correo electrónico es obligatorio.',
            'password' => 'El campo contraseña es obligatorio.',
        ]);

        $this->post('/register', ['name' => 'Ana', 'email' => 'no-es-un-correo', 'password' => 'clave-larga-123', 'password_confirmation' => 'otra-distinta'])
            ->assertSessionHasErrors([
                'email' => 'El campo correo electrónico debe ser una dirección de correo válida.',
                'password' => 'La confirmación de contraseña no coincide.',
            ]);

        $this->post('/register', ['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'corta', 'password_confirmation' => 'corta'])
            ->assertSessionHasErrors(['password' => 'El campo contraseña debe tener al menos 8 caracteres.']);
    }

    public function test_un_correo_ya_registrado_se_avisa_en_espanol(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        $this->post('/register', ['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'clave-larga-123', 'password_confirmation' => 'clave-larga-123'])
            ->assertSessionHasErrors(['email' => 'El correo electrónico ya ha sido registrado.']);
    }

    public function test_las_credenciales_incorrectas_se_avisan_en_espanol(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        $this->post('/login', ['email' => 'ana@example.com', 'password' => 'incorrecta'])
            ->assertSessionHasErrors(['email' => 'Estas credenciales no coinciden con nuestros registros.']);
    }

    public function test_demasiados_intentos_de_inicio_de_sesion_se_avisan_en_espanol(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        foreach (range(1, 5) as $intento) {
            $this->post('/login', ['email' => 'ana@example.com', 'password' => 'incorrecta']);
        }

        $this->post('/login', ['email' => 'ana@example.com', 'password' => 'incorrecta'])
            ->assertSessionHasErrors('email');

        $mensaje = app('session.store')->get('errors')->getBag('default')->first('email');

        $this->assertStringStartsWith('Demasiados intentos de inicio de sesión.', $mensaje);
    }

    public function test_el_aviso_de_recuperar_contrasena_sale_en_espanol(): void
    {
        $this->post('/forgot-password', ['email' => 'nadie@example.com'])
            ->assertSessionHasErrors(['email' => 'No encontramos un usuario con esa dirección de correo electrónico.']);
    }
}
