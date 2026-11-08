<?php

namespace Database\Seeders;

use App\Enums\ScheduleBlockType;
use App\Models\BusinessHour;
use App\Models\ScheduleBlock;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Business hours and clinic closures registered by the administrator (whole days).
 * Physician absences are seeded later, once there are appointments they can affect.
 */
class ScheduleSeeder extends Seeder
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

        $admin = User::where('email', UserSeeder::ADMIN)->firstOrFail();
        $today = CarbonImmutable::today();
        $navidad = $today->setDate($today->year, 12, 25);
        $navidad = $navidad->lt($today) ? $navidad->addYear() : $navidad;

        foreach ([
            ['Feriado local', $today->subDays(24), $today->subDays(24)],
            ['Navidad', $navidad, $navidad],
            ['Año Nuevo', $navidad->addDays(7), $navidad->addDays(7)],
            ['Vacaciones del consultorio', $today->addWeeks(6)->startOfWeek(), $today->addWeeks(6)->startOfWeek()->addDays(4)],
        ] as [$motivo, $inicio, $fin]) {
            ScheduleBlock::create([
                'tipo' => ScheduleBlockType::CierreConsultorio,
                'fecha_inicio' => $inicio,
                'fecha_fin' => $fin,
                'motivo' => $motivo,
                'registrado_por' => $admin->id,
            ]);
        }
    }
}
