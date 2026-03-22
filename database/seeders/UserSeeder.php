<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'nom'       => 'OUEDRAOGO',
                'prenom'    => 'Amédée',
                'login'     => 'admin',
                'email'     => 'admin@imprigest.bf',
                'telephone' => '+22665530101',
                'password'  => Hash::make('Admin@1234'),
                'role'      => User::ROLE_ADMIN,
                'actif'     => true,
            ],
            [
                'nom'       => 'Traoré',
                'prenom'    => 'Salif',
                'login'     => 'superviseur',
                'email'     => 'superviseur@imprigest.bf',
                'telephone' => '+226 70 00 00 02',
                'password'  => Hash::make('Super@1234'),
                'role'      => User::ROLE_SUPERVISEUR,
                'actif'     => true,
            ],
            [
                'nom'       => 'Ouédraogo',
                'prenom'    => 'Aminata',
                'login'     => 'operateur',
                'email'     => 'operateur@imprigest.bf',
                'telephone' => '+226 70 00 00 03',
                'password'  => Hash::make('Oper@1234'),
                'role'      => User::ROLE_OPERATEUR,
                'actif'     => true,
            ],
            [
                'nom'       => 'Sawadogo',
                'prenom'    => 'Fatima',
                'login'     => 'caissier',
                'email'     => 'caissier@imprigest.bf',
                'telephone' => '+226 70 00 00 04',
                'password'  => Hash::make('Caiss@1234'),
                'role'      => User::ROLE_CAISSIER,
                'actif'     => true,
            ],
            [
                'nom'       => 'Kaboré',
                'prenom'    => 'Moussa',
                'login'     => 'consultant',
                'email'     => 'consultant@imprigest.bf',
                'telephone' => '+226 70 00 00 05',
                'password'  => Hash::make('Consult@1234'),
                'role'      => User::ROLE_CONSULTANT,
                'actif'     => true,
            ],
        ];

        foreach ($users as $userData) {
            User::updateOrCreate(
                ['login' => $userData['login']],
                $userData
            );
        }
        $this->command->table(
            ['Login', 'Rôle', 'Mot de passe'],
            collect($users)->map(fn ($u) => [
                $u['login'],
                $u['role'],
                // Affiche le mot de passe en clair seulement en dev
                app()->isLocal() ? str_replace('Hash::make(\'', '', rtrim($u['password'], ')')) : '***',
            ])->toArray()
        );
    }
}
