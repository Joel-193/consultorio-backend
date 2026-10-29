<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\MedicalHistory;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Pregnancy;
use App\Models\PrenatalControl;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seeds fictitious development data only. Never load real patient data here.
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->admin()->create(['nombre' => 'Administrador', 'email' => 'admin@consultorio.test']);
        $medico = User::factory()->medico()->create(['nombre' => 'Dr. Médico de Prueba', 'email' => 'medico@consultorio.test']);
        $secretaria = User::factory()->secretaria()->create(['nombre' => 'Secretaria de Prueba', 'email' => 'secretaria@consultorio.test']);

        $services = collect([
            ['nombre' => 'Consulta ginecológica', 'precio' => 40],
            ['nombre' => 'Control prenatal', 'precio' => 40],
            ['nombre' => 'Ecografía obstétrica', 'precio' => 50],
            ['nombre' => 'Ecografía transvaginal', 'precio' => 50],
            ['nombre' => 'Papanicolaou', 'precio' => 25],
        ])->map(fn (array $service) => Service::factory()->create($service));

        Patient::factory(30)->create()->each(function (Patient $patient) use ($medico, $secretaria, $services): void {
            MedicalHistory::factory()->for($patient)->create();

            Appointment::factory()->for($patient)->create(['registrado_por' => $secretaria->id]);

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
}
