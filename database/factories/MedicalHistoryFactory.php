<?php

namespace Database\Factories;

use App\Models\MedicalHistory;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MedicalHistory>
 */
class MedicalHistoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $partos = fake()->numberBetween(0, 3);
        $cesareas = fake()->numberBetween(0, 2);
        $abortos = fake()->numberBetween(0, 1);

        return [
            'patient_id' => Patient::factory(),
            'menarquia' => fake()->numberBetween(10, 15),
            'ciclos' => fake()->randomElement(['28/5 regulares', '30/4 regulares', 'irregulares']),
            'gestas' => $partos + $cesareas + $abortos,
            'partos' => $partos,
            'abortos' => $abortos,
            'cesareas' => $cesareas,
            'fum' => fake()->dateTimeBetween('-2 months')->format('Y-m-d'),
            'metodo_anticonceptivo' => fake()->optional()->randomElement(['DIU', 'implante', 'preservativo', 'oral']),
            'ultimo_pap' => fake()->optional()->dateTimeBetween('-3 years')?->format('Y-m-d'),
            'alergias' => fake()->optional(0.2)->randomElement(['Penicilina', 'Sulfas', 'AINES']),
            'antecedentes_patologicos' => fake()->optional()->sentence(),
            'antecedentes_familiares' => fake()->optional()->sentence(),
        ];
    }
}
