<?php

namespace Database\Seeders;

use App\Models\BusinessHour;
use Illuminate\Database\Seeder;

/**
 * Provisional business hours (to confirm with the physician). Used in every environment.
 */
class BusinessHoursSeeder extends Seeder
{
    public function run(): void
    {
        // Monday to Friday 09:00–13:00 and 15:00–19:00; Wednesday also 19:00–20:30 (three shifts); Saturday morning.
        foreach (range(1, 5) as $dia) {
            BusinessHour::create(['dia_semana' => $dia, 'hora_inicio' => '09:00', 'hora_fin' => '13:00']);
            BusinessHour::create(['dia_semana' => $dia, 'hora_inicio' => '15:00', 'hora_fin' => '19:00']);
        }

        BusinessHour::create(['dia_semana' => 3, 'hora_inicio' => '19:00', 'hora_fin' => '20:30']);
        BusinessHour::create(['dia_semana' => 6, 'hora_inicio' => '09:00', 'hora_fin' => '13:00']);
    }
}
