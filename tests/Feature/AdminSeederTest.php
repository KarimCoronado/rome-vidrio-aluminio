<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class AdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_crea_el_admin_con_las_credenciales_de_la_configuracion(): void
    {
        config(['admin.email' => 'dueno@rome.test', 'admin.password' => 'clave-segura-123']);

        $this->seed(AdminSeeder::class);

        $admin = User::where('email', 'dueno@rome.test')->firstOrFail();

        $this->assertTrue($admin->isAdmin());
        $this->assertTrue(Hash::check('clave-segura-123', $admin->password));
    }

    public function test_volver_a_sembrar_no_pisa_la_contrasena(): void
    {
        config(['admin.email' => 'dueno@rome.test', 'admin.password' => 'clave-segura-123']);
        $this->seed(AdminSeeder::class);

        $admin = User::where('email', 'dueno@rome.test')->firstOrFail();
        $admin->forceFill(['password' => 'otra-clave-456'])->save();

        $this->seed(AdminSeeder::class);

        $this->assertTrue(Hash::check('otra-clave-456', $admin->fresh()->password));
    }

    public function test_en_produccion_exige_las_credenciales(): void
    {
        $this->app['env'] = 'production';
        config(['admin.email' => null, 'admin.password' => null]);

        $this->expectException(RuntimeException::class);

        (new AdminSeeder)->run();
    }
}
