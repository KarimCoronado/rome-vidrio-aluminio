<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('admin.email');
        $password = config('admin.password');

        if (app()->isProduction() && (blank($email) || blank($password))) {
            throw new RuntimeException(
                'Define ADMIN_EMAIL y ADMIN_PASSWORD en el .env antes de sembrar el administrador.'
            );
        }

        $admin = User::firstOrNew(['email' => $email ?: 'admin@rome.test']);

        // Nombre y contraseña solo al crear la cuenta: volver a sembrar no debe pisar
        // lo que el administrador haya cambiado desde su perfil.
        if (! $admin->exists) {
            $admin->name = 'Administrador';
            $admin->password = $password ?: 'password';
        }

        $admin->forceFill([
            'role' => 'admin',
            'email_verified_at' => $admin->email_verified_at ?? now(),
        ])->save();
    }
}
