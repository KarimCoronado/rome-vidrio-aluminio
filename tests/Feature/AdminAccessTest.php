<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_invitado_es_enviado_al_login(): void
    {
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_un_cliente_no_puede_entrar_al_panel(): void
    {
        $cliente = User::factory()->create();

        $this->actingAs($cliente)->get('/admin')->assertForbidden();
    }

    public function test_el_admin_ve_el_panel(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Panel de administración');
    }
}
