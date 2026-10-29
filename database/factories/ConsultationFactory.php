<?php

namespace Database\Factories;

use App\Models\Consultation;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Consultation>
 */
class ConsultationFactory extends Factory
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
            'appointment_id' => null,
            'medico_id' => User::factory()->medico(),
            'fecha' => fake()->dateTimeBetween('-6 months')->format('Y-m-d'),
            'motivo' => fake()->randomElement(['Control ginecológico', 'Control prenatal', 'Dolor pélvico', 'Flujo vaginal']),
            'examen_fisico' => fake()->optional()->sentence(),
            'diagnostico' => fake()->sentence(),
            'cie10' => fake()->optional()->randomElement(['Z34.0', 'N76.0', 'N94.6', 'Z01.4']),
            'tratamiento' => fake()->optional()->sentence(),
            'indicaciones' => fake()->optional()->sentence(),
        ];
    }
}
