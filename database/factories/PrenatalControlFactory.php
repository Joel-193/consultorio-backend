<?php

namespace Database\Factories;

use App\Models\Pregnancy;
use App\Models\PrenatalControl;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PrenatalControl>
 */
class PrenatalControlFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pregnancy_id' => Pregnancy::factory(),
            'consultation_id' => null,
            'fecha' => now()->toDateString(),
            'peso' => fake()->randomFloat(2, 50, 90),
            'presion_sistolica' => fake()->numberBetween(100, 130),
            'presion_diastolica' => fake()->numberBetween(60, 85),
            'altura_uterina' => fake()->randomFloat(1, 12, 34),
            'fcf' => fake()->numberBetween(120, 160),
            'movimientos_fetales' => true,
            'edema' => false,
            'observaciones' => null,
        ];
    }
}
