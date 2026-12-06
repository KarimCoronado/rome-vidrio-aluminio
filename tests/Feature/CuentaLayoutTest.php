<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * El área de la cuenta (panel, perfil y administración) usa el encabezado de ROME, siempre en claro,
 * y trae el botón para volver a la página principal.
 */
class CuentaLayoutTest extends TestCase
{
    use RefreshDatabase;

    /** El botón es un enlace a la página principal con la flecha y el texto "Volver a la página principal". */
    private function assertBotonParaVolver(string $html): void
    {
        $this->assertMatchesRegularExpression(
            '#<a href="'.preg_quote(route('inicio'), '#').'"[^>]*>\s*<svg.*?</svg>\s*Volver a la página principal\s*</a>#s',
            $html
        );
    }

    public function test_el_panel_del_cliente_trae_el_boton_para_volver_a_la_pagina_principal(): void
    {
        $html = $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertBotonParaVolver($html);
    }

    public function test_el_boton_para_volver_tambien_esta_en_el_perfil_y_en_la_administracion(): void
    {
        $this->assertBotonParaVolver(
            $this->actingAs(User::factory()->create())->get(route('profile.edit'))->assertOk()->getContent()
        );

        $admin = User::factory()->admin()->create();

        foreach ([route('admin.index'), route('admin.materials.index')] as $url) {
            $this->assertBotonParaVolver($this->actingAs($admin)->get($url)->assertOk()->getContent());
        }
    }

    public function test_el_panel_del_cliente_ofrece_cotizar_y_el_whatsapp(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pedir una cotización')
            ->assertSee('¿Dudas con los precios?')
            ->assertSee(config('negocio.whatsapp_url'), false)
            ->assertDontSee('Cotizaciones de clientes')
            ->assertDontSee('Agenda');
    }

    public function test_el_panel_del_admin_cambia_cotizar_y_whatsapp_por_cotizaciones_de_clientes_y_agenda(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Cotizaciones de clientes')
            ->assertSee('Agenda')
            ->assertSee(route('admin.materials.index'), false)
            ->assertDontSee('Pedir una cotización')
            ->assertDontSee('¿Dudas con los precios?')
            ->assertDontSee('Escribir por WhatsApp');
    }

    public function test_la_pagina_de_administracion_muestra_las_mismas_tarjetas_del_taller(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.index'))
            ->assertOk()
            ->assertSee('Panel de administración')
            ->assertSee('Cotizaciones de clientes')
            ->assertSee('Materiales')
            ->assertSee('Agenda');
    }

    public function test_el_cliente_no_ve_los_enlaces_de_administracion(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Administración')
            ->assertDontSee(route('admin.index'), false)
            ->assertDontSee(route('admin.materials.index'), false);
    }

    public function test_el_admin_ve_los_enlaces_de_administracion(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Administración')
            ->assertSee(route('admin.index'), false)
            ->assertSee(route('admin.materials.index'), false);
    }

    public function test_las_paginas_de_la_cuenta_usan_el_encabezado_de_rome_y_no_el_de_laravel(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(config('negocio.nombre'))
            ->assertSee(asset(config('negocio.logos.encabezado.archivo')), false)
            ->assertDontSee('Log Out')
            ->assertDontSee('Dashboard');
    }

    public function test_las_paginas_de_la_cuenta_siempre_van_en_claro(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('id="theme-toggle"', false)
            ->assertDontSee("localStorage.getItem('tema')", false);
    }

    public function test_se_puede_cerrar_sesion_desde_el_panel_y_desde_el_sitio_publico(): void
    {
        $usuario = User::factory()->create();

        $this->actingAs($usuario)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Cerrar sesión')
            ->assertSee('action="'.route('logout').'"', false);

        $this->actingAs($usuario)
            ->get('/')
            ->assertOk()
            ->assertSee('Mi cuenta')
            ->assertSee('Salir')
            ->assertSee('action="'.route('logout').'"', false);
    }

    public function test_un_visitante_que_pide_el_panel_va_al_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_el_panel_escapa_el_nombre_del_usuario(): void
    {
        $this->actingAs(User::factory()->create(['name' => '<b>Karim</b>']))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('<b>Karim</b>', false)
            ->assertSee('&lt;b&gt;Karim&lt;/b&gt;', false);
    }
}
