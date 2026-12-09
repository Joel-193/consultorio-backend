<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Local and testing get fictitious development and demo data only (never real patient data).
 * Dates are relative to today, so the agenda always has past, current and upcoming data.
 * Any other environment (production) gets only what the clinic needs (ProductionSeeder).
 *
 * php artisan migrate:fresh --seed
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->call(ProductionSeeder::class);

            return;
        }

        $this->call([
            UserSeeder::class,
            ScheduleSeeder::class,
            CatalogSeeder::class,
            PatientSeeder::class,
            AppointmentSeeder::class,
            PaymentSeeder::class,
            AbsenceSeeder::class,
            PregnancyScenarioSeeder::class,
        ]);
    }
}
