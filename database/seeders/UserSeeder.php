<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Cria usuários iniciais (admin e evaluator) para testes locais.
     */
    public function run(): void
    {
        if (app()->isLocal()) {
            $admin = User::firstOrCreate(
                ['email' => 'admin@simposio.local'],
                [
                    'name' => 'Administrador do Simpósio',
                    'password' => 'password',
                    'email_verified_at' => now(),
                ],
            );
            $admin->assignRole('admin');

            $evaluator = User::firstOrCreate(
                ['email' => 'avaliador@simposio.local'],
                [
                    'name' => 'Avaliador Exemplo',
                    'password' => 'password',
                    'email_verified_at' => now(),
                ],
            );
            $evaluator->assignRole('evaluator');
        }

    }
}
