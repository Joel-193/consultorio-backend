<?php

namespace Database\Seeders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Local and testing get fictitious development and demo data only (never real patient data).
 * Dates are relative to today, so the agenda always has past, current and upcoming data.
 * Any other environment (production) gets only what the clinic needs (ProductionSeeder).
 *
 * php artisan migrate:fresh --seed
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Fixed seed for fake(): the same run always produces the same fictitious data
     * (relative dates still depend on the day they run).
     */
    private const FAKER_SEED = 20261209;

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->call(ProductionSeeder::class);

            return;
        }

        fake()->seed(self::FAKER_SEED);

        // Some seeders depend on the current time (today's appointments already started, walk-in payments
        // so far today). Outside tests the reference time is fixed to noon, so runs on the same day give the
        // same data. Tests that travel in time keep their own clock.
        $tiempoPrevio = Carbon::getTestNow();
        if ($tiempoPrevio === null) {
            Carbon::setTestNow(CarbonImmutable::today('America/Guayaquil')->setTime(12, 0));
        }

        try {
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
        } finally {
            Carbon::setTestNow($tiempoPrevio);
        }
    }
}
