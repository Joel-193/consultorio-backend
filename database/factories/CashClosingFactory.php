<?php

namespace Database\Factories;

use App\Models\CashClosing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashClosing>
 */
class CashClosingFactory extends Factory
{
    /**
     * Define the model's default state: a day closed with cash only.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $cash = fake()->randomFloat(2, 40, 400);

        return [
            'fecha' => today(),
            'cerrado_por' => User::factory()->secretaria(),
            'cerrado_en' => now(),
            'efectivo_cantidad' => fake()->numberBetween(1, 10),
            'efectivo_total' => $cash,
            'transferencias_cantidad' => 0,
            'transferencias_total' => 0,
            'pendientes_cantidad' => 0,
            'pendientes_total' => 0,
            'anulados_cantidad' => 0,
            'total_cobrado' => $cash,
        ];
    }
}
