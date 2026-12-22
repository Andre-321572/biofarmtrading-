<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class JusUserSeeder extends Seeder
{
    /**
     * Compte du responsable de la production des jus.
     * firstOrCreate : relancer le seeder ne réinitialise pas un mot de passe déjà changé.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'jus@biofarmtrading.com'],
            [
                'name' => 'Responsable Production Jus',
                'password' => Hash::make('password'),
                'role' => 'jus',
            ]
        );
    }
}
