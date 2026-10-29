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
            'fecha' => fake()->dateTimeBetween('now', '+1 month')->format('Y-m-d'),
            'hora' => fake()->randomElement(['08:00', '08:30', '09:00', '09:30', '10:00', '15:00', '16:00']),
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
