<?php

namespace Database\Factories;

use App\Enums\ScheduleBlockType;
use App\Models\ScheduleBlock;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScheduleBlock>
 */
class ScheduleBlockFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $inicio = fake()->dateTimeBetween('+1 week', '+2 months');

        return [
            'tipo' => ScheduleBlockType::CierreConsultorio,
            'fecha_inicio' => $inicio->format('Y-m-d'),
            'fecha_fin' => $inicio->format('Y-m-d'),
            'hora_inicio' => null,
            'hora_fin' => null,
            'motivo' => fake()->randomElement(['Feriado', 'Vacaciones', 'Congreso médico']),
            'registrado_por' => User::factory()->admin(),
        ];
    }

    /**
     * A physician absence, registered by the given physician (or a new one).
     */
    public function ausencia(?User $medico = null): static
    {
        return $this->state(fn (array $attributes) => [
            'tipo' => ScheduleBlockType::AusenciaMedico,
            'registrado_por' => $medico ?? User::factory()->medico(),
        ]);
    }

    public function parcial(string $horaInicio = '15:00', string $horaFin = '19:00'): static
    {
        return $this->state(fn (array $attributes) => ['hora_inicio' => $horaInicio, 'hora_fin' => $horaFin]);
    }
}
