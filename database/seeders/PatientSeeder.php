<?php

namespace Database\Seeders;

use App\Enums\PregnancyRisk;
use App\Models\MedicalHistory;
use App\Models\Patient;
use App\Models\Pregnancy;
use App\Models\PrenatalControl;
use Illuminate\Database\Seeder;

/**
 * Fictitious patients with their clinical history, some of them pregnant. Never load real data here.
 */
class PatientSeeder extends Seeder
{
    public const TOTAL = 30;

    public function run(): void
    {
        Patient::factory(self::TOTAL)->state(fn () => [
            'ocupacion' => fake()->optional(0.8)->randomElement(['Comerciante', 'Docente', 'Enfermera', 'Estudiante', 'Ama de casa', 'Contadora', 'Abogada', 'Agricultora', 'Secretaria', 'Ingeniera']),
            'direccion' => fake()->optional(0.8)->randomElement(['Av. 4 de Noviembre y Calle 13', 'Barrio Los Esteros', 'Cdla. Universitaria', 'Av. Flavio Reyes', 'Barrio Jocay', 'Calle 10 y Av. 24']),
        ])->create()->each(fn (Patient $patient) => MedicalHistory::factory()->for($patient)->create([
            'antecedentes_patologicos' => fake()->optional(0.5)->randomElement(['Hipotiroidismo en tratamiento', 'Asma leve', 'Anemia ferropénica', 'Migraña']),
            'antecedentes_familiares' => fake()->optional(0.5)->randomElement(['Madre con diabetes tipo 2', 'Padre hipertenso', 'Abuela con cáncer de mama', 'Sin antecedentes de importancia']),
        ]));

        collect(fake()->randomElements(Patient::orderBy('id')->get()->all(), min(8, Patient::count())))->each(function (Patient $patient, int $i): void {
            $pregnancy = $i === 0
                ? Pregnancy::factory()->for($patient)->finalizado()->create()
                : Pregnancy::factory()->for($patient)->create(['riesgo' => $i === 1 ? PregnancyRisk::Alto : PregnancyRisk::Bajo]);

            $fecha = $pregnancy->fum->copy()->addWeeks(8);

            $hasta = $pregnancy->fecha_cierre ?? today();

            while ($fecha->lte($hasta) && $fecha->lte($pregnancy->fum->copy()->addWeeks(40))) {
                PrenatalControl::factory()->for($pregnancy)->create(['fecha' => $fecha->toDateString()]);
                $fecha = $fecha->addWeeks(fake()->numberBetween(4, 6));
            }
        });

        // A deleted patient (soft delete): the physician still sees her history; the secretary does not.
        Patient::factory()->create()->delete();
    }
}
