<?php

namespace Database\Factories;

use App\Models\ConsultationType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ConsultationType>
 */
class ConsultationTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => fake()->unique()->words(3, true),
            'duracion_minutos' => fake()->randomElement([null, 15, 30, 45, 60]),
            'activo' => true,
        ];
    }

    public function inactivo(): static
    {
        return $this->state(fn (array $attributes) => ['activo' => false]);
    }
}
