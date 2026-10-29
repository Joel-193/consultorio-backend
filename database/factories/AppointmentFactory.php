<?php

namespace Database\Factories;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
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
            'registrado_por' => User::factory()->secretaria(),
            // A unique future day per appointment avoids clashing with the one-programada-per-slot index.
            'fecha' => now()->addDays(fake()->unique()->numberBetween(1, 3650))->toDateString(),
            'hora' => fake()->randomElement(['09:00', '09:30', '10:00', '11:00', '15:00', '16:00', '17:30']),
            'motivo' => fake()->optional()->randomElement(['Control', 'Control prenatal', 'Ecografía', 'Dolor pélvico']),
            'estado' => AppointmentStatus::Programada,
            'observaciones' => null,
        ];
    }

    public function atendida(): static
    {
        return $this->state(fn (array $attributes) => [
            'fecha' => fake()->dateTimeBetween('-1 month', 'yesterday')->format('Y-m-d'),
            'estado' => AppointmentStatus::Atendida,
        ]);
    }

    public function cancelada(): static
    {
        return $this->state(fn (array $attributes) => ['estado' => AppointmentStatus::Cancelada]);
    }

    public function noAsistio(): static
    {
        return $this->state(fn (array $attributes) => [
            'fecha' => fake()->dateTimeBetween('-1 month', 'yesterday')->format('Y-m-d'),
            'estado' => AppointmentStatus::NoAsistio,
        ]);
    }
}
