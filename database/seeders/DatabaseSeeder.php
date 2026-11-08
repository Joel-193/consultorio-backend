<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\BusinessHour;
use App\Models\Consultation;
use App\Models\ConsultationType;
use App\Models\MedicalHistory;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Pregnancy;
use App\Models\PrenatalControl;
use App\Models\ScheduleBlock;
use App\Models\Service;
use App\Models\User;
use App\Services\AgendaService;
use Illuminate\Database\Seeder;

/**
 * Seeds fictitious development data only. Never load real patient data here.
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(AgendaService $agenda): void
    {
        User::factory()->admin()->create(['nombre' => 'Administrador', 'email' => 'admin@consultorio.test']);
        $medico = User::factory()->medico()->create(['nombre' => 'Dr. Médico de Prueba', 'email' => 'medico@consultorio.test']);
        $secretaria = User::factory()->secretaria()->create(['nombre' => 'Secretaria de Prueba', 'email' => 'secretaria@consultorio.test']);

        $this->seedBusinessHours();
        $this->seedHolidays($medico);

        $services = collect([
            ['nombre' => 'Consulta ginecológica', 'precio' => 40],
            ['nombre' => 'Control prenatal', 'precio' => 40],
            ['nombre' => 'Ecografía obstétrica', 'precio' => 50],
            ['nombre' => 'Ecografía transvaginal', 'precio' => 50],
            ['nombre' => 'Papanicolaou', 'precio' => 25],
        ])->map(fn (array $service) => Service::factory()->create($service));

        Patient::factory(30)->create()->each(function (Patient $patient) use ($medico, $secretaria, $services, $agenda): void {
            MedicalHistory::factory()->for($patient)->create();

            [$fecha, $inicio, $fin] = $this->freeSlot($agenda);
            Appointment::factory()->for($patient)->create([
                'registrado_por' => $secretaria->id,
                'consultation_type_id' => ConsultationType::where('duracion_minutos', 30)->inRandomOrder()->value('id'),
                'fecha' => $fecha,
                'hora_inicio' => $inicio,
                'hora_fin' => $fin,
            ]);

            $appointment = Appointment::factory()->atendida()->for($patient)->create(['registrado_por' => $secretaria->id]);

            $consultation = Consultation::factory()->for($patient)->create([
                'appointment_id' => $appointment->id,
                'medico_id' => $medico->id,
                'fecha' => $appointment->fecha,
            ]);

            $service = $services->random();
            Payment::factory()->for($patient)->create([
                'service_id' => $service->id,
                'consultation_id' => $consultation->id,
                'registrado_por' => $secretaria->id,
                'monto' => $service->precio,
                'fecha_pago' => $appointment->fecha->setTime(10, 0),
            ]);
        });

        Patient::query()->inRandomOrder()->limit(8)->get()->each(function (Patient $patient): void {
            $pregnancy = Pregnancy::factory()->for($patient)->create();

            PrenatalControl::factory()->for($pregnancy)->create([
                'fecha' => $pregnancy->fum->copy()->addWeeks(fake()->numberBetween(6, 10)),
            ]);
        });
    }

    /**
     * Provisional business hours: Monday to Friday 09:00–13:00 and 15:00–19:00,
     * Saturday 09:00–13:00. To be confirmed with the physician.
     */
    private function seedBusinessHours(): void
    {
        foreach (range(1, 5) as $dia) {
            BusinessHour::create(['dia_semana' => $dia, 'hora_inicio' => '09:00', 'hora_fin' => '13:00']);
            BusinessHour::create(['dia_semana' => $dia, 'hora_inicio' => '15:00', 'hora_fin' => '19:00']);
        }

        BusinessHour::create(['dia_semana' => 6, 'hora_inicio' => '09:00', 'hora_fin' => '13:00']);
    }

    /**
     * Upcoming Christmas and New Year's Day as example blocks.
     */
    private function seedHolidays(User $medico): void
    {
        $navidad = today()->setMonth(12)->setDay(25);
        $navidad = $navidad->isPast() ? $navidad->addYear() : $navidad;

        ScheduleBlock::create(['fecha_inicio' => $navidad, 'fecha_fin' => $navidad, 'motivo' => 'Navidad', 'registrado_por' => $medico->id]);
        ScheduleBlock::create(['fecha_inicio' => $navidad->copy()->addDays(7), 'fecha_fin' => $navidad->copy()->addDays(7), 'motivo' => 'Año Nuevo', 'registrado_por' => $medico->id]);
    }

    /**
     * Pick a random free 30 minute range within the next three weeks.
     *
     * @return array{0: string, 1: string, 2: string}
     */
    private function freeSlot(AgendaService $agenda): array
    {
        do {
            $fecha = today()->addDays(fake()->numberBetween(1, 21));
            $starts = collect($agenda->freeIntervals($fecha))
                ->flatMap(fn (array $interval) => range($interval[0], $interval[1] - 30, 30))
                ->all();
        } while ($starts === []);

        $start = fake()->randomElement($starts);

        return [$fecha->toDateString(), AgendaService::formatMinutes($start), AgendaService::formatMinutes($start + 30)];
    }
}
