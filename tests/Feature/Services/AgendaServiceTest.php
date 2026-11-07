<?php

use App\Models\Appointment;
use App\Models\ScheduleBlock;
use App\Services\AgendaService;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->travelTo('2026-11-02 08:00'); // Monday
    seedBusinessHours();
    $this->agenda = app(AgendaService::class);
});

function reasonFor(string $fecha, string $hora): ?array
{
    return test()->agenda->unavailabilityReason(CarbonImmutable::parse($fecha), $hora);
}

describe('unavailabilityReason', function () {
    it('accepts a free slot inside business hours', function (string $fecha, string $hora) {
        expect(reasonFor($fecha, $hora))->toBeNull();
    })->with([
        'morning start' => ['2026-11-03', '09:00'],
        'last morning slot' => ['2026-11-03', '12:30'],
        'afternoon' => ['2026-11-03', '15:00'],
        'saturday' => ['2026-11-07', '10:00'],
        'later today' => ['2026-11-02', '09:00'],
    ]);

    it('rejects dates and times in the past', function (string $fecha, string $hora) {
        expect(reasonFor($fecha, $hora))->toBe(['campo' => 'fecha', 'mensaje' => 'No se pueden agendar citas en fechas u horas pasadas.']);
    })->with([
        'yesterday' => ['2026-11-01', '10:00'],
        'earlier today' => ['2026-11-02', '07:30'],
    ]);

    it('rejects days without business hours', function () {
        expect(reasonFor('2026-11-08', '10:00'))->toBe(['campo' => 'fecha', 'mensaje' => 'El consultorio no atiende los domingos.']);
    });

    it('rejects times outside the shifts or appointments that would end after closing', function (string $hora) {
        expect(reasonFor('2026-11-03', $hora))->toBe([
            'campo' => 'hora',
            'mensaje' => "La cita de las {$hora} (30 minutos) queda fuera del horario de atención del martes 03/11/2026: 09:00–13:00 y 15:00–19:00.",
        ]);
    })->with(['08:30', '12:45', '13:00', '14:00', '18:45', '19:00']);

    it('rejects a fully blocked day with its reason', function () {
        ScheduleBlock::factory()->create(['fecha_inicio' => '2026-12-25', 'fecha_fin' => '2026-12-25', 'motivo' => 'Navidad']);

        expect(reasonFor('2026-12-25', '10:00'))->toBe(['campo' => 'fecha', 'mensaje' => 'El consultorio no atiende el 25/12/2026: Navidad']);
    });

    it('rejects any day inside a multi-day block', function () {
        ScheduleBlock::factory()->create(['fecha_inicio' => '2026-11-16', 'fecha_fin' => '2026-11-20', 'motivo' => 'Vacaciones']);

        expect(reasonFor('2026-11-18', '10:00')['mensaje'])->toBe('El consultorio no atiende el 18/11/2026: Vacaciones')
            ->and(reasonFor('2026-11-21', '10:00'))->toBeNull();
    });

    it('rejects only the blocked hours of a partial block', function () {
        ScheduleBlock::factory()->parcial('15:00', '19:00')->create(['fecha_inicio' => '2026-11-04', 'fecha_fin' => '2026-11-04', 'motivo' => 'Congreso']);

        expect(reasonFor('2026-11-04', '16:00'))->toBe(['campo' => 'fecha', 'mensaje' => 'El consultorio no atiende el 04/11/2026 de 15:00 a 19:00: Congreso'])
            ->and(reasonFor('2026-11-04', '10:00'))->toBeNull();
    });

    it('rejects an appointment overlapping another scheduled one', function (string $hora) {
        Appointment::factory()->create(['fecha' => '2026-11-03', 'hora' => '10:00']);

        expect(reasonFor('2026-11-03', $hora))->toBe(['campo' => 'hora', 'mensaje' => 'Ya existe una cita el 03/11/2026 a las 10:00.']);
    })->with(['10:00', '09:45', '10:15']);

    it('ignores cancelled appointments and the appointment being rescheduled', function () {
        Appointment::factory()->cancelada()->create(['fecha' => '2026-11-03', 'hora' => '10:00']);
        $rescheduled = Appointment::factory()->create(['fecha' => '2026-11-03', 'hora' => '11:00']);

        expect(reasonFor('2026-11-03', '10:00'))->toBeNull()
            ->and($this->agenda->unavailabilityReason(CarbonImmutable::parse('2026-11-03'), '11:00', $rescheduled))->toBeNull();
    });
});

describe('availableSlots', function () {
    it('lists every 30 minute slot of both shifts', function () {
        expect($this->agenda->availableSlots(CarbonImmutable::parse('2026-11-03')))->toBe([
            '09:00', '09:30', '10:00', '10:30', '11:00', '11:30', '12:00', '12:30',
            '15:00', '15:30', '16:00', '16:30', '17:00', '17:30', '18:00', '18:30',
        ]);
    });

    it('excludes taken slots, partially blocked hours and past times', function () {
        $this->travelTo('2026-11-03 10:10');
        Appointment::factory()->create(['fecha' => '2026-11-03', 'hora' => '11:00']);
        ScheduleBlock::factory()->parcial('15:00', '17:00')->create(['fecha_inicio' => '2026-11-03', 'fecha_fin' => '2026-11-03']);

        expect($this->agenda->availableSlots(CarbonImmutable::parse('2026-11-03')))->toBe([
            '10:30', '11:30', '12:00', '12:30', '17:00', '17:30', '18:00', '18:30',
        ]);
    });

    it('returns no slots for closed, blocked or past days', function (string $fecha) {
        ScheduleBlock::factory()->create(['fecha_inicio' => '2026-12-25', 'fecha_fin' => '2026-12-25']);

        expect($this->agenda->availableSlots(CarbonImmutable::parse($fecha)))->toBe([]);
    })->with(['sunday' => '2026-11-08', 'holiday' => '2026-12-25', 'past' => '2026-10-30']);

    it('uses the configured appointment duration', function () {
        config(['consultorio.duracion_cita' => 60]);

        expect($this->agenda->availableSlots(CarbonImmutable::parse('2026-11-07')))->toBe(['09:00', '10:00', '11:00', '12:00']);
    });
});

describe('affectedAppointments', function () {
    it('returns the scheduled appointments inside the block', function () {
        $inside = Appointment::factory()->create(['fecha' => '2026-11-04', 'hora' => '16:00']);
        Appointment::factory()->create(['fecha' => '2026-11-04', 'hora' => '10:00']);
        Appointment::factory()->cancelada()->create(['fecha' => '2026-11-04', 'hora' => '17:00']);
        $block = ScheduleBlock::factory()->parcial('15:00', '19:00')->create(['fecha_inicio' => '2026-11-04', 'fecha_fin' => '2026-11-04']);

        expect($this->agenda->affectedAppointments($block)->modelKeys())->toBe([$inside->id]);
    });

    it('leaves out appointments that already ended, comparing the date and the time in Guayaquil', function () {
        $this->travelTo('2026-11-02 20:00'); // Already November 3rd in UTC.
        $block = ScheduleBlock::factory()->create(['fecha_inicio' => '2026-11-01', 'fecha_fin' => '2026-11-03']);
        Appointment::factory()->create(['fecha' => '2026-11-01', 'hora' => '10:00']);
        Appointment::factory()->create(['fecha' => '2026-11-02', 'hora' => '19:00']);
        $inProgress = Appointment::factory()->create(['fecha' => '2026-11-02', 'hora' => '19:45']);
        $laterToday = Appointment::factory()->create(['fecha' => '2026-11-02', 'hora' => '20:15']);
        $tomorrow = Appointment::factory()->create(['fecha' => '2026-11-03', 'hora' => '10:00']);

        expect($this->agenda->affectedAppointments($block)->modelKeys())->toBe([$inProgress->id, $laterToday->id, $tomorrow->id]);
    });
});
