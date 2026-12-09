<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Data a real clinic needs: the administrator account (from .env) and the catalog.
 * No patients, staff accounts with known passwords, closures or appointments.
 */
class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('consultorio.admin.email');
        $password = config('consultorio.admin.password');

        if (blank($email) || blank($password)) {
            throw new RuntimeException('Defina ADMIN_EMAIL y ADMIN_PASSWORD en .env antes de sembrar la base de producción.');
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'nombre' => config('consultorio.admin.nombre'),
                'password' => $password,
                'rol' => UserRole::Admin,
                'activo' => true,
            ],
        );

        $this->call([
            CatalogSeeder::class,
            BusinessHoursSeeder::class,
        ]);
    }
}
