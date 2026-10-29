<?php

namespace Database\Factories;

use App\Models\BusinessHour;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BusinessHour>
 */
class BusinessHourFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'dia_semana' => fake()->numberBetween(1, 5),
            'hora_inicio' => '09:00',
            'hora_fin' => '13:00',
        ];
    }

    public function tarde(): static
    {
        return $this->state(fn (array $attributes) => ['hora_inicio' => '15:00', 'hora_fin' => '19:00']);
    }
}
