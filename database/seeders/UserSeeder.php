<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Staff accounts: one per role plus an inactive secretary that cannot log in.
 */
class UserSeeder extends Seeder
{
    public const ADMIN = 'admin@consultorio.com';

    public const MEDICO = 'medico@consultorio.com';

    public const SECRETARIA = 'secretaria@consultorio.com';

    public function run(): void
    {
        User::factory()->admin()->create([
            'nombre' => 'Administrador',
            'email' => self::ADMIN,
            'telefono' => '0991234567',
            'password' => Hash::make('$admin-193'),
        ]);
        User::factory()->medico()->create([
            'nombre' => 'Dr. Freddy Pin',
            'email' => self::MEDICO,
            'telefono' => '0987654321',
            'password' => Hash::make('$medico-193'),
        ]);
        User::factory()->secretaria()->create([
            'nombre' => 'María Secretaria',
            'email' => self::SECRETARIA,
            'telefono' => '0998765432',
            'password' => Hash::make('$secretaria-193'),
        ]);
        User::factory()->secretaria()->inactivo()->create([
            'nombre' => 'Secretaria Anterior',
            'email' => 'anterior@consultorio.com',
            'telefono' => '0976543210',
            'password' => Hash::make('$secretaria-193'),
        ]);
    }
}
