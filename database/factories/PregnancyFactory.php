<?php

namespace Database\Factories;

use App\Enums\PregnancyRisk;
use App\Enums\PregnancyStatus;
use App\Models\Patient;
use App\Models\Pregnancy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pregnancy>
 */
class PregnancyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'patient_id' => Patient::factory(),
            'fum' => fake()->dateTimeBetween('-8 months', '-6 weeks')->format('Y-m-d'),
            'estado' => PregnancyStatus::EnCurso,
            'riesgo' => PregnancyRisk::Bajo,
            'observaciones' => null,
        ];
    }

    public function altoRiesgo(): static
    {
        return $this->state(fn (array $attributes) => ['riesgo' => PregnancyRisk::Alto]);
    }

    public function finalizado(): static
    {
        return $this->state(fn (array $attributes) => [
            'fum' => fake()->dateTimeBetween('-2 years', '-11 months')->format('Y-m-d'),
            'estado' => PregnancyStatus::Finalizado,
        ]);
    }
}
