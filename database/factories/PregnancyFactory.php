<?php

namespace Database\Factories;

use App\Enums\PregnancyClosureReason;
use App\Enums\PregnancyRisk;
use App\Enums\PregnancyStatus;
use App\Models\Patient;
use App\Models\Pregnancy;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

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

    /**
     * A pregnancy closed by birth at about 39 weeks.
     */
    public function finalizado(): static
    {
        return $this->state(function (array $attributes) {
            $fum = fake()->dateTimeBetween('-2 years', '-11 months')->format('Y-m-d');

            return [
                'fum' => $fum,
                'estado' => PregnancyStatus::Finalizado,
                'motivo_cierre' => PregnancyClosureReason::Parto,
                'fecha_cierre' => Carbon::parse($fum)->addWeeks(39)->addDays(fake()->numberBetween(0, 6))->toDateString(),
            ];
        });
    }

    /**
     * Closed with the given reason on the given date (FUM + weeks when it is an int).
     */
    public function cerrado(PregnancyClosureReason $motivo, ?int $semanas = null, ?string $observaciones = null): static
    {
        return $this->state(fn (array $attributes) => [
            'estado' => PregnancyStatus::Finalizado,
            'motivo_cierre' => $motivo,
            'fecha_cierre' => $semanas === null ? null : Carbon::parse($attributes['fum'])->addWeeks($semanas)->toDateString(),
            'observaciones_cierre' => $observaciones,
        ]);
    }
}
