<?php

use App\Enums\AppointmentStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Laravel\Sanctum\Sanctum;

function cashPayload(array $overrides = []): array
{
    return [
        'patient_id' => test()->patient->id,
        'service_id' => test()->service->id,
        'monto' => 40,
        'metodo_pago' => 'efectivo',
        ...$overrides,
    ];
}

beforeEach(function () {
    $this->travelTo('2026-11-10 10:00');
    $this->secretaria = User::factory()->secretaria()->create();
    $this->patient = Patient::factory()->create();
    $this->service = Service::factory()->create(['nombre' => 'Consulta ginecológica', 'precio' => 40]);
});

it('returns 401 when no token is provided', function () {
    $this->getJson('/api/payments')->assertUnauthorized();
});

describe('roles', function () {
    it('lets the administrator read the cash closing totals, but not the payments, receipts nor change them', function () {
        $payment = Payment::factory()->pendiente()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson('/api/payments')->assertForbidden();
        $this->getJson("/api/payments/{$payment->id}")->assertForbidden();
        $this->get("/api/payments/{$payment->id}/receipt")->assertForbidden();
        $this->getJson('/api/cash-closing')->assertOk()->assertJsonPath('data.pagos', []);
        $this->postJson('/api/payments', cashPayload())->assertForbidden();
        $this->postJson("/api/payments/{$payment->id}/confirm")->assertForbidden();
        $this->postJson("/api/payments/{$payment->id}/void", ['motivo_anulacion' => 'Cobro duplicado'])->assertForbidden();

        expect($payment->fresh()->estado)->toBe(PaymentStatus::Pendiente);
    });

    it('returns 403 to the physician on every payment endpoint', function () {
        $payment = Payment::factory()->create();
        Sanctum::actingAs(User::factory()->medico()->create());

        $this->getJson('/api/payments')->assertForbidden();
        $this->getJson("/api/payments/{$payment->id}")->assertForbidden();
        $this->getJson("/api/payments/{$payment->id}/receipt")->assertForbidden();
        $this->getJson('/api/cash-closing')->assertForbidden();
        $this->postJson('/api/payments', cashPayload())->assertForbidden();
        $this->postJson("/api/payments/{$payment->id}/confirm")->assertForbidden();
        $this->postJson("/api/payments/{$payment->id}/void", ['motivo_anulacion' => 'Cobro duplicado'])->assertForbidden();
    });

    it('does not expose update or delete: payments are voided, never edited', function () {
        $payment = Payment::factory()->create();
        Sanctum::actingAs($this->secretaria);

        $this->putJson("/api/payments/{$payment->id}", ['monto' => 1])->assertMethodNotAllowed();
        $this->deleteJson("/api/payments/{$payment->id}")->assertMethodNotAllowed();
    });
});

describe('store', function () {
    it('registers a cash payment as paid with the next receipt number', function () {
        Payment::factory()->create(['numero_recibo' => 122]);
        Sanctum::actingAs($this->secretaria);

        $this->postJson('/api/payments', cashPayload(['referencia' => 'ignorada', 'monto' => 35.5]))
            ->assertCreated()
            ->assertJsonPath('data.numero_recibo', '000123')
            ->assertJsonPath('data.estado', 'pagado')
            ->assertJsonPath('data.metodo_pago', 'efectivo')
            ->assertJsonPath('data.monto', 35.5)
            ->assertJsonPath('data.referencia', null)
            ->assertJsonPath('data.patient.id', $this->patient->id)
            ->assertJsonPath('data.service.nombre', 'Consulta ginecológica')
            ->assertJsonPath('data.registrado_por.id', $this->secretaria->id);

        expect(Payment::latest('id')->first()->fecha_pago->toDateTimeString())->toBe('2026-11-10 10:00:00');
    });

    it('registers a transfer as pending until it is confirmed', function () {
        Sanctum::actingAs($this->secretaria);

        $this->postJson('/api/payments', cashPayload(['metodo_pago' => 'transferencia', 'referencia' => ' 00451236 ', 'banco' => 'Banco Pichincha']))
            ->assertCreated()
            ->assertJsonPath('data.numero_recibo', '000001')
            ->assertJsonPath('data.estado', 'pendiente')
            ->assertJsonPath('data.referencia', '00451236')
            ->assertJsonPath('data.banco', 'Banco Pichincha')
            ->assertJsonPath('data.confirmado_por', null);
    });

    it('rejects an amount above the price of the service but accepts the price and a discount', function () {
        Sanctum::actingAs($this->secretaria);

        $this->postJson('/api/payments', cashPayload(['monto' => 40.01]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.monto.0', 'El monto no puede superar el precio del servicio (40,00).');

        $this->postJson('/api/payments', cashPayload(['monto' => 40]))->assertCreated();
        $this->postJson('/api/payments', cashPayload(['monto' => 30]))->assertCreated();

        expect(Payment::count())->toBe(2);
    });

    it('requires the receipt reference of a transfer', function () {
        Sanctum::actingAs($this->secretaria);

        $this->postJson('/api/payments', cashPayload(['metodo_pago' => 'transferencia', 'referencia' => '  ']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.referencia.0', 'Ingrese el número de comprobante de la transferencia.');
    });

    it('rejects invalid payments', function (array $overrides, string $field) {
        Sanctum::actingAs($this->secretaria);

        $this->postJson('/api/payments', cashPayload($overrides))->assertUnprocessable()->assertJsonValidationErrors($field);

        expect(Payment::count())->toBe(0);
    })->with([
        'card is out of scope' => [['metodo_pago' => 'tarjeta'], 'metodo_pago'],
        'zero amount' => [['monto' => 0], 'monto'],
        'three decimals' => [['monto' => 10.555], 'monto'],
        'missing service' => [['service_id' => null], 'service_id'],
        'missing patient' => [['patient_id' => 999], 'patient_id'],
    ]);

    it('rejects an inactive service and a deleted patient', function () {
        $inactive = Service::factory()->inactivo()->create();
        $deleted = Patient::factory()->create();
        $deleted->delete();
        Sanctum::actingAs($this->secretaria);

        $this->postJson('/api/payments', cashPayload(['service_id' => $inactive->id]))
            ->assertJsonPath('errors.service_id.0', 'El servicio no existe o está inactivo.');
        $this->postJson('/api/payments', cashPayload(['patient_id' => $deleted->id]))
            ->assertJsonPath('errors.patient_id.0', 'El paciente no existe o fue eliminado.');
    });

    it('links the payment to a consultation of the same patient only', function () {
        $own = Consultation::factory()->for($this->patient)->create();
        $other = Consultation::factory()->create();
        Sanctum::actingAs($this->secretaria);

        $this->postJson('/api/payments', cashPayload(['consultation_id' => $other->id]))
            ->assertJsonPath('errors.consultation_id.0', 'La consulta no pertenece a este paciente.');
        $this->postJson('/api/payments', cashPayload(['consultation_id' => $own->id]))
            ->assertCreated()
            ->assertJsonPath('data.consultation_id', $own->id);
    });

    it('links the payment to the consultation of an attended appointment of the patient', function () {
        $attended = Appointment::factory()->for($this->patient)->create(['estado' => AppointmentStatus::Atendida, 'fecha' => '2026-11-10']);
        $consultation = Consultation::factory()->for($this->patient)->create(['appointment_id' => $attended->id]);
        $withoutConsultation = Appointment::factory()->for($this->patient)->create(['estado' => AppointmentStatus::Atendida, 'fecha' => '2026-11-09']);
        $scheduled = Appointment::factory()->for($this->patient)->create(['fecha' => '2026-11-11']);
        $otherPatient = Appointment::factory()->create(['estado' => AppointmentStatus::Atendida]);
        Sanctum::actingAs($this->secretaria);

        $this->postJson('/api/payments', cashPayload(['appointment_id' => $attended->id]))
            ->assertCreated()
            ->assertJsonPath('data.consultation_id', $consultation->id);
        $this->postJson('/api/payments', cashPayload(['appointment_id' => $withoutConsultation->id]))
            ->assertCreated()
            ->assertJsonPath('data.consultation_id', null);
        $this->postJson('/api/payments', cashPayload(['appointment_id' => $scheduled->id]))
            ->assertJsonPath('errors.appointment_id.0', 'Solo se pueden cobrar citas atendidas.');
        $this->postJson('/api/payments', cashPayload(['appointment_id' => $otherPatient->id]))
            ->assertJsonPath('errors.appointment_id.0', 'La cita no pertenece a este paciente.');
        $this->postJson('/api/payments', cashPayload(['appointment_id' => $attended->id, 'consultation_id' => $consultation->id]))
            ->assertJsonValidationErrors('appointment_id');
    });
});

describe('receipt numbers', function () {
    it('never reuses the number of a voided payment', function () {
        Sanctum::actingAs($this->secretaria);

        $first = $this->postJson('/api/payments', cashPayload())->json('data.id');
        $this->postJson("/api/payments/{$first}/void", ['motivo_anulacion' => 'Cobro duplicado'])->assertOk();

        $this->postJson('/api/payments', cashPayload())->assertJsonPath('data.numero_recibo', '000002');
        expect(Payment::find($first)->numero_recibo)->toBe(1);
    });

    it('keeps receipt numbers unique in the database', function () {
        Payment::factory()->create(['numero_recibo' => 7]);

        expect(fn () => Payment::factory()->create(['numero_recibo' => 7]))
            ->toThrow(UniqueConstraintViolationException::class);
    });
});

describe('confirm', function () {
    it('confirms a pending transfer and records who did it', function () {
        $payment = Payment::factory()->pendiente()->create();
        Sanctum::actingAs($this->secretaria);

        $this->postJson("/api/payments/{$payment->id}/confirm")
            ->assertOk()
            ->assertJsonPath('data.estado', 'pagado')
            ->assertJsonPath('data.confirmado_por.id', $this->secretaria->id);

        expect($payment->fresh()->confirmado_en->toDateTimeString())->toBe('2026-11-10 10:00:00');
    });

    it('returns 409 for a payment that is not a pending transfer', function (string $state) {
        $payment = Payment::factory()->{$state}()->create();
        Sanctum::actingAs($this->secretaria);

        $this->postJson("/api/payments/{$payment->id}/confirm")
            ->assertConflict()
            ->assertJsonPath('message', 'Solo se puede confirmar una transferencia pendiente.');
    })->with(['transferencia', 'anulado']);
});

describe('void', function () {
    it('voids a payment with its reason, keeping who and when', function (string $state) {
        $payment = Payment::factory()->{$state}()->create();
        Sanctum::actingAs($this->secretaria);

        $this->postJson("/api/payments/{$payment->id}/void", ['motivo_anulacion' => 'Se registró dos veces'])
            ->assertOk()
            ->assertJsonPath('data.estado', 'anulado')
            ->assertJsonPath('data.motivo_anulacion', 'Se registró dos veces')
            ->assertJsonPath('data.anulado_por.id', $this->secretaria->id)
            ->assertJsonPath('data.numero_recibo', $payment->formattedReceiptNumber());
    })->with(['transferencia', 'pendiente']);

    it('requires a reason', function () {
        $payment = Payment::factory()->create();
        Sanctum::actingAs($this->secretaria);

        $this->postJson("/api/payments/{$payment->id}/void", ['motivo_anulacion' => ''])
            ->assertJsonPath('errors.motivo_anulacion.0', 'Indique el motivo de la anulación.');

        expect($payment->fresh()->estado)->toBe(PaymentStatus::Pagado);
    });

    it('returns 409 when the payment is already voided', function () {
        $payment = Payment::factory()->anulado()->create();
        Sanctum::actingAs($this->secretaria);

        $this->postJson("/api/payments/{$payment->id}/void", ['motivo_anulacion' => 'Otra vez'])
            ->assertConflict()
            ->assertJsonPath('message', 'Este pago ya está anulado.');
    });
});

describe('index', function () {
    it('lists the most recent first and filters by patient, state, method and period', function () {
        $older = Payment::factory()->for($this->patient)->create(['fecha_pago' => '2026-11-01 09:00']);
        $newer = Payment::factory()->for($this->patient)->pendiente()->create(['fecha_pago' => '2026-11-09 09:00']);
        Payment::factory()->create(['fecha_pago' => '2026-11-05 09:00']);
        Sanctum::actingAs($this->secretaria);

        expect($this->getJson("/api/payments?patient_id={$this->patient->id}")->json('data.*.id'))->toBe([$newer->id, $older->id])
            ->and($this->getJson('/api/payments?estado=pendiente')->json('data.*.id'))->toBe([$newer->id])
            ->and($this->getJson('/api/payments?metodo_pago=efectivo&from=2026-11-01&to=2026-11-04')->json('data.*.id'))->toBe([$older->id]);
    });

    it('searches by patient name or receipt number', function () {
        $patient = Patient::factory()->create(['nombres' => 'Ana María', 'apellidos' => 'Zambrano']);
        $byName = Payment::factory()->for($patient)->create();
        $byNumber = Payment::factory()->create(['numero_recibo' => 4567]);
        Sanctum::actingAs($this->secretaria);

        expect($this->getJson('/api/payments?search=zambrano')->json('data.*.id'))->toBe([$byName->id])
            ->and($this->getJson('/api/payments?search=004567')->json('data.*.id'))->toBe([$byNumber->id]);
    });
});

describe('receipt', function () {
    it('returns the receipt as an inline PDF named after its number', function () {
        $payment = Payment::factory()->create(['numero_recibo' => 15]);
        Sanctum::actingAs($this->secretaria);

        $response = $this->get("/api/payments/{$payment->id}/receipt")->assertOk();

        expect($response->headers->get('Content-Type'))->toBe('application/pdf')
            ->and($response->headers->get('Content-Disposition'))->toContain('inline')->toContain('recibo-000015.pdf')
            ->and($response->getContent())->toStartWith('%PDF');
    });

    it('prints a receipt, never an invoice, and marks it when voided', function () {
        config(['consultorio.ruc' => '1712345678001', 'consultorio.telefono' => null]);
        $payment = Payment::factory()->for($this->patient)->transferencia()->anulado()->create([
            'numero_recibo' => 9, 'monto' => 1250.5, 'referencia' => 'ABC-123',
        ]);

        $html = view('receipts.payment', ['payment' => $payment->load(['patient', 'service', 'registradoPor', 'anuladoPor']), 'consultorio' => config('consultorio')])->render();

        expect($html)->toContain('RECIBO DE PAGO', 'N.º 000009', 'Este documento no constituye factura.', 'ANULADO', 'Cobro duplicado.',
            'RUC: 1712345678001', '$ 1.250,50', 'Transferencia', 'ABC-123', $this->patient->apellidos)
            ->not->toContain('Teléfono:')
            ->not->toContain('FACTURA N');
    });

    it('warns on the receipt of a pending transfer', function () {
        $payment = Payment::factory()->pendiente()->create();

        $html = view('receipts.payment', ['payment' => $payment->load(['patient', 'service', 'registradoPor', 'anuladoPor']), 'consultorio' => config('consultorio')])->render();

        expect($html)->toContain('Transferencia pendiente de confirmación')->not->toContain('ANULADO');
    });
});

describe('services', function () {
    it('lists the catalog with prices, optionally only the active ones', function () {
        Service::factory()->inactivo()->create(['nombre' => 'Antiguo']);
        Sanctum::actingAs($this->secretaria);

        $this->getJson('/api/services')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/services?activo=1')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nombre', 'Consulta ginecológica')
            ->assertJsonPath('data.0.precio', 40);
    });
});

it('stores the database checks: a cash payment is never pending and a transfer needs its reference', function () {
    expect(fn () => Payment::factory()->create(['metodo_pago' => PaymentMethod::Efectivo, 'estado' => PaymentStatus::Pendiente]))
        ->toThrow(QueryException::class)
        ->and(fn () => Payment::factory()->create(['metodo_pago' => PaymentMethod::Transferencia, 'referencia' => null]))
        ->toThrow(QueryException::class);
});
