<?php

namespace Tests\Feature\Auth;

use App\Mail\Transport\BrevoTransport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_registrarse_no_falla_si_brevo_rechaza_el_correo_de_verificacion(): void
    {
        // Caso real: el remitente todavía no está verificado en Brevo y la API responde 400.
        config(['mail.default' => 'brevo', 'mail.mailers.brevo.key' => 'clave-de-prueba']);
        Http::fake([BrevoTransport::ENDPOINT => Http::response(['code' => 'invalid_parameter', 'message' => 'Sender is not valid'], 400)]);

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        // La cuenta se crea, la persona entra y puede pedir que le reenvíen el correo desde el aviso de verificación.
        $this->assertDatabaseHas('users', ['email' => 'test@example.com']);
        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertFalse(User::firstWhere('email', 'test@example.com')->hasVerifiedEmail());
    }
}
