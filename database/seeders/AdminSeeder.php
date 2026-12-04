<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrNew([
            'email' => env('ADMIN_EMAIL', 'admin@rome.test'),
        ]);

        $admin->forceFill([
            'name' => 'Administrador',
            'password' => env('ADMIN_PASSWORD', 'password'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ])->save();
    }
}