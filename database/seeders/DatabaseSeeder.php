<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seeds fictitious development and demo data only. Never load real patient data here.
 * Dates are relative to today, so the agenda always has past, current and upcoming data.
 *
 * php artisan migrate:fresh --seed
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            ScheduleSeeder::class,
            CatalogSeeder::class,
            PatientSeeder::class,
            AppointmentSeeder::class,
            AbsenceSeeder::class,
        ]);
    }
}
