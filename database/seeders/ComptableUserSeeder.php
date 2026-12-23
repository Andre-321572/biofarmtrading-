<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ComptableUserSeeder extends Seeder
{
    /**
     * Compte du comptable.
     * firstOrCreate : relancer le seeder ne réinitialise pas un mot de passe déjà changé.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'comptable@biofarmtrading.com'],
            [
                'name' => 'Comptable',
                'password' => Hash::make('password'),
                'role' => 'comptable',
            ]
        );
    }
}
