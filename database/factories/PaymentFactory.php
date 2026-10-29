<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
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
            'service_id' => Service::factory(),
            'consultation_id' => null,
            'registrado_por' => User::factory()->secretaria(),
            'monto' => fake()->randomFloat(2, 20, 150),
            'estado' => PaymentStatus::Pagado,
            'fecha_pago' => now(),
            'observaciones' => null,
        ];
    }

    public function pendiente(): static
    {
        return $this->state(fn (array $attributes) => [
            'estado' => PaymentStatus::Pendiente,
            'fecha_pago' => null,
        ]);
    }

    public function anulado(): static
    {
        return $this->state(fn (array $attributes) => ['estado' => PaymentStatus::Anulado]);
    }
}
