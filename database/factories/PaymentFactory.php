<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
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
     * Define the model's default state: a cash payment, already paid.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'numero_recibo' => fn () => Payment::nextReceiptNumber(),
            'patient_id' => Patient::factory(),
            'service_id' => Service::factory(),
            'consultation_id' => null,
            'registrado_por' => User::factory()->secretaria(),
            'monto' => fake()->randomFloat(2, 20, 150),
            'metodo_pago' => PaymentMethod::Efectivo,
            'referencia' => null,
            'banco' => null,
            'estado' => PaymentStatus::Pagado,
            'fecha_pago' => now(),
            'observaciones' => null,
        ];
    }

    /**
     * A bank transfer already confirmed by the secretary.
     */
    public function transferencia(): static
    {
        return $this->state(fn (array $attributes) => [
            'metodo_pago' => PaymentMethod::Transferencia,
            'referencia' => (string) fake()->numerify('########'),
            'banco' => fake()->randomElement(['Banco Pichincha', 'Banco Guayaquil', 'Produbanco', 'Banco del Pacífico', null]),
            'confirmado_por' => $attributes['registrado_por'],
            'confirmado_en' => $attributes['fecha_pago'],
        ]);
    }

    /**
     * A bank transfer waiting for the secretary to confirm the money arrived.
     */
    public function pendiente(): static
    {
        return $this->transferencia()->state(fn (array $attributes) => [
            'estado' => PaymentStatus::Pendiente,
            'confirmado_por' => null,
            'confirmado_en' => null,
        ]);
    }

    public function anulado(): static
    {
        return $this->state(fn (array $attributes) => [
            'estado' => PaymentStatus::Anulado,
            'anulado_por' => $attributes['registrado_por'],
            'anulado_en' => $attributes['fecha_pago'],
            'motivo_anulacion' => 'Cobro duplicado.',
        ]);
    }
}
