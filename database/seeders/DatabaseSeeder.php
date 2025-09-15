<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Es crucial llamar al seeder de roles PRIMERO.
        $this->call(RoleSeeder::class);

        // 2. Crear el usuario de prueba y asignarle el rol de 'sistemas'.
        $user = User::factory()->create([
            'name' => 'Sistemas',
            'email' => 'smontiel@vidapetsoficial.com',
        ]);
        $user->assignRole('sistemas');

        // 3. Llamar a otros seeders.
        $this->call(CostoArticuloSeeder::class);

    }
}
