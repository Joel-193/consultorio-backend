<?php

namespace Database\Factories;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\User;
use App\Services\AgendaService;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    /**
     * Non-overlapping 30-minute starts inside the test shifts (09:00–13:00 and 15:00–19:00).
     */
    private const STARTS = [
        '09:00', '09:30', '10:00', '10:30', '11:00', '11:30', '12:00', '12:30',
        '15:00', '15:30', '16:00', '16:30', '17:00', '17:30', '18:00', '18:30',
    ];

    /**
     * Next start to hand out. Taken in turn (not at random), so appointments created
     * on the same day never overlap: `appointments_sin_solape` would reject them.
     */
    private static int $nextStart = 0;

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
            'hora_inicio' => self::STARTS[self::$nextStart++ % count(self::STARTS)],
            // 30 minutes after the start unless a test sets it.
            'hora_fin' => fn (array $attributes) => AgendaService::formatMinutes(AgendaService::toMinutes($attributes['hora_inicio']) + 30),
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
