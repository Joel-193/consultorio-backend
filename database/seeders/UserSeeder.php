<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Staff accounts (password "password"): one per role plus an inactive secretary that cannot log in.
 */
class UserSeeder extends Seeder
{
    public const ADMIN = 'admin@consultorio.test';

    public const MEDICO = 'medico@consultorio.test';

    public const SECRETARIA = 'secretaria@consultorio.test';

    public function run(): void
    {
        User::factory()->admin()->create(['nombre' => 'Administrador', 'email' => self::ADMIN, 'telefono' => '0991234567']);
        User::factory()->medico()->create(['nombre' => 'Dr. Freddy Pin', 'email' => self::MEDICO, 'telefono' => '0987654321']);
        User::factory()->secretaria()->create(['nombre' => 'María Secretaria', 'email' => self::SECRETARIA, 'telefono' => '0998765432']);
        User::factory()->secretaria()->inactivo()->create(['nombre' => 'Secretaria Anterior', 'email' => 'anterior@consultorio.test', 'telefono' => '0976543210']);
    }
}
