<?php

namespace Database\Seeders;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Models\BusinessHour;
use App\Models\CashClosing;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\ScheduleBlock;
use App\Models\Service;
use App\Models\User;
use App\Services\AgendaService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Payments as the secretary would have charged them, from the data already seeded:
 *
 * - Every attended appointment with a consultation is charged when it ends (cash or a
 *   confirmed transfer); a procedure is charged as "Colocación de DIU". Some visits add an
 *   ultrasound or a Pap smear the same day.
 * - Mistakes are voided with a real reason and charged again, as the module requires
 *   (payments are never edited): a duplicate charge, a wrong service or a wrong amount.
 * - Transfers of the last three days may still wait for confirmation.
 * - Every working day of the last week (today only before now) has walk-in charges, so
 *   any recent cash closing has data.
 * - Past days are already closed (cash_closings), except yesterday and today.
 *
 * It can run again on an existing database: it only charges consultations without payments
 * and only adds walk-in charges on days that have none. On an empty table, receipts are numbered
 * in chronological order, as they would have been issued.
 *
 * php artisan db:seed --class=PaymentSeeder
 */
class PaymentSeeder extends Seeder
{
    /** Reasons the secretary writes when voiding a mistake. */
    private const array MOTIVOS = [
        'duplicado' => 'Cobro duplicado: se registró dos veces el mismo pago.',
        'servicio' => 'Se registró con el servicio equivocado.',
        'monto' => 'Monto incorrecto: no se aplicó el descuento acordado.',
    ];

    /** Days back (besides today) with walk-in charges, so recent cash closings have data. */
    private const int DIAS_SIN_CITA = 7;

    /** @var Collection<string, Service> */
    private Collection $services;

    private User $secretaria;

    public function run(): void
    {
        $this->secretaria = User::where('email', UserSeeder::SECRETARIA)->firstOrFail();
        $this->services = Service::all()->keyBy('nombre');
        $emptyTable = Payment::doesntExist();

        Appointment::query()
            ->with(['consultation', 'consultationType'])
            ->where('estado', AppointmentStatus::Atendida)
            ->whereHas('consultation', fn ($query) => $query->whereDoesntHave('payments'))
            ->orderBy('fecha')
            ->orderBy('hora_fin')
            ->get()
            ->each(fn (Appointment $appointment) => $this->chargeAppointment($appointment));

        $this->chargeWalkIns();
        $this->keepOnePendingTransfer();

        if ($emptyTable) {
            $this->renumberReceipts();
        }

        $this->closePastDays();
    }

    /**
     * The secretary closed the till at the end of every past day with charges, except yesterday
     * and today, which stay open to try the cash closing. A closing taken while a transfer was
     * pending shows as outdated once that transfer is confirmed.
     */
    private function closePastDays(): void
    {
        $closed = CashClosing::pluck('fecha')->map->toDateString()->all();

        Payment::query()
            ->whereDate('fecha_pago', '<', today()->subDay())
            ->selectRaw('fecha_pago::date AS dia, max(fecha_pago) AS ultimo')
            ->groupByRaw('fecha_pago::date')
            ->get()
            ->reject(fn (Payment $day) => in_array(CarbonImmutable::parse($day->dia)->toDateString(), $closed, true))
            ->each(fn (Payment $day) => DB::statement('CALL sp_cerrar_caja(?, ?, ?)', [
                CarbonImmutable::parse($day->dia)->toDateString(),
                $this->secretaria->id,
                CarbonImmutable::parse($day->ultimo)->addMinutes(30)->toDateTimeString(),
            ]));
    }

    /**
     * Charge an attended appointment when it ends, sometimes with an extra service the same day.
     */
    private function chargeAppointment(Appointment $appointment): void
    {
        $paidAt = CarbonImmutable::parse("{$appointment->fecha->toDateString()} {$appointment->hora_fin}");
        $service = $appointment->consultationType?->nombre === 'Procedimiento menor'
            ? $this->services['Colocación de DIU']
            : $this->services['Consulta ginecológica'];
        $base = [
            'patient_id' => $appointment->patient_id,
            'consultation_id' => $appointment->consultation->id,
        ];

        // One in eight charges had a mistake, voided and charged again.
        $mistake = fake()->boolean(12) ? fake()->randomElement(array_keys(self::MOTIVOS)) : null;

        if ($mistake !== null) {
            $wrongService = $mistake === 'servicio' ? fake()->randomElement($this->services->except($service->nombre)->all()) : $service;
            $this->voided($base + [
                'service_id' => $wrongService->id,
                'monto' => $mistake === 'monto' ? $service->precio + 10 : $wrongService->precio,
            ], $paidAt, self::MOTIVOS[$mistake]);
            $paidAt = $paidAt->addMinutes(3);
        }

        $this->charge($base + ['service_id' => $service->id, 'monto' => $service->precio], $paidAt);

        if (fake()->boolean(15)) {
            $extra = $this->services[fake()->randomElement(['Ecografía transvaginal', 'Papanicolaou'])];
            $this->charge($base + ['service_id' => $extra->id, 'monto' => $extra->precio], $paidAt->addMinutes(20));
        }
    }

    /**
     * Walk-in charges (Pap smear, ultrasound) on every working day of the last week, inside the
     * shifts and, today, only before the current time, so any recent cash closing has data:
     * cash, transfers (pending only in the last three days) and, some days, a voided mistake.
     */
    private function chargeWalkIns(): void
    {
        $now = CarbonImmutable::now();

        foreach (range(self::DIAS_SIN_CITA, 0) as $daysAgo) {
            $day = CarbonImmutable::today()->subDays($daysAgo);
            $closed = ScheduleBlock::overlappingDates($day, $day)->whereNull('hora_inicio')->exists();
            $shifts = BusinessHour::forDate($day);
            $hasWalkIns = Payment::whereDate('fecha_pago', $day)->whereNull('consultation_id')->exists();

            if ($closed || $shifts->isEmpty() || $hasWalkIns) {
                continue;
            }

            // Minutes of the day inside the shifts (and already past, today), every 5 minutes.
            $minutes = $shifts->flatMap(fn (BusinessHour $shift) => range(
                AgendaService::toMinutes($shift->hora_inicio),
                AgendaService::toMinutes($shift->hora_fin) - 5,
                5,
            ))->filter(fn (int $minute) => $day->addMinutes($minute)->lt($now))->values();

            if ($minutes->count() < 4) {
                continue;
            }

            $times = collect(fake()->randomElements($minutes->all(), min(fake()->numberBetween(2, 4), $minutes->count())))->sort()->values();
            $patients = collect(fake()->randomElements(Patient::orderBy('id')->get()->all(), min($times->count(), Patient::count())));

            foreach ($times as $i => $minute) {
                $service = $this->services[fake()->randomElement(['Papanicolaou', 'Ecografía obstétrica', 'Ecografía transvaginal'])];
                $attributes = ['patient_id' => $patients[$i]->id, 'service_id' => $service->id, 'monto' => $service->precio];
                $paidAt = $day->addMinutes($minute);

                // Some days the first charge had the wrong service: voided and charged again.
                if ($i === 0 && fake()->boolean(30)) {
                    $wrong = fake()->randomElement($this->services->except($service->nombre)->all());
                    $this->voided([...$attributes, 'service_id' => $wrong->id, 'monto' => $wrong->precio], $paidAt, self::MOTIVOS['servicio']);
                    $paidAt = $paidAt->addMinutes(2)->min($now);
                }

                $this->charge($attributes, $paidAt);
            }
        }
    }

    /**
     * The cash closing should show a transfer waiting for confirmation: if the random charges
     * left none in the last three days, the latest walk-in patient paid one more service by
     * transfer a few minutes later. A new charge, because `trg_pagos_inmutables` forbids
     * turning a registered cash payment into a transfer.
     */
    private function keepOnePendingTransfer(): void
    {
        $recent = Payment::whereDate('fecha_pago', '>=', today()->subDays(3));

        if ((clone $recent)->where('estado', PaymentStatus::Pendiente)->exists()) {
            return;
        }

        $latest = (clone $recent)->whereNull('consultation_id')
            ->where('estado', PaymentStatus::Pagado)
            ->latest('fecha_pago')
            ->first();

        if ($latest === null) {
            return;
        }

        $service = fake()->randomElement($this->services->except($latest->service->nombre)->all());
        $paidAt = CarbonImmutable::parse($latest->fecha_pago)->addMinutes(5)->min(CarbonImmutable::now());
        $this->charge(['patient_id' => $latest->patient_id, 'service_id' => $service->id, 'monto' => $service->precio], $paidAt, 'pendiente');
    }

    /**
     * Register a charge. Without a method: mostly cash, some confirmed transfers and, in
     * the last three days, an occasional transfer still pending.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function charge(array $attributes, CarbonImmutable $paidAt, ?string $method = null): void
    {
        $recent = $paidAt->gte(CarbonImmutable::today()->subDays(3));
        $method ??= fake()->randomElement([...array_fill(0, 7, 'efectivo'), 'transferencia', 'transferencia', $recent ? 'pendiente' : 'transferencia']);
        $factory = Payment::factory();

        if ($method !== 'efectivo') {
            $factory = $factory->{$method}();
        }

        $factory->create([
            ...$attributes,
            'registrado_por' => $this->secretaria->id,
            'fecha_pago' => $paidAt,
            ...($method === 'transferencia' ? [
                'confirmado_por' => $this->secretaria->id,
                'confirmado_en' => $paidAt->addHours(2)->min(CarbonImmutable::now()),
            ] : []),
        ]);
    }

    /**
     * Register a cash charge that the secretary voided a few minutes later.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function voided(array $attributes, CarbonImmutable $paidAt, string $reason): void
    {
        Payment::factory()->anulado()->create([
            ...$attributes,
            'registrado_por' => $this->secretaria->id,
            'fecha_pago' => $paidAt,
            'anulado_por' => $this->secretaria->id,
            'anulado_en' => $paidAt->addMinutes(2)->min(CarbonImmutable::now()),
            'motivo_anulacion' => $reason,
        ]);
    }

    /**
     * Number the receipts in chronological order, as they would have been issued. Only for
     * demo data in an empty table: `trg_pagos_inmutables` forbids changing a receipt number,
     * so it is disabled for these two statements.
     */
    private function renumberReceipts(): void
    {
        DB::transaction(function (): void {
            DB::statement('ALTER TABLE payments DISABLE TRIGGER trg_pagos_inmutables');
            DB::statement('UPDATE payments SET numero_recibo = numero_recibo + 1000000');
            DB::statement('UPDATE payments p SET numero_recibo = n.rn FROM (SELECT id, row_number() OVER (ORDER BY fecha_pago, id) AS rn FROM payments) n WHERE p.id = n.id');
            DB::statement('ALTER TABLE payments ENABLE TRIGGER trg_pagos_inmutables');
        });
    }
}
