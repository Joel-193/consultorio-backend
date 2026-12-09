<?php

use App\Enums\PaymentStatus;
use App\Enums\ScheduleBlockType;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\BusinessHour;
use App\Models\Consultation;
use App\Models\MedicalHistory;
use App\Models\Payment;
use App\Models\Pregnancy;
use App\Models\PrenatalControl;
use App\Models\ScheduleBlock;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Run a statement that must fail inside a savepoint, so the test transaction survives the error.
 */
function failing(Closure $statement): Closure
{
    return fn () => DB::transaction($statement);
}

/**
 * PostgreSQL objects of the `create_report_functions_and_payments_trigger` migration,
 * called directly (the endpoints that use them are covered by their own tests).
 */
describe('trg_pagos_inmutables', function () {
    it('never lets a payment be deleted', function () {
        $payment = Payment::factory()->create();

        expect(failing(fn () => $payment->delete()))->toThrow(QueryException::class, 'Los pagos no se eliminan');
        expect(Payment::count())->toBe(1);
    });

    it('keeps the receipt data of a registered payment', function (array $change) {
        $payment = Payment::factory()->create(['monto' => 40]);

        expect(failing(fn () => $payment->update($change)))->toThrow(QueryException::class, 'Un pago registrado no cambia');
    })->with([
        'amount' => [['monto' => 1]],
        'receipt number' => [['numero_recibo' => 999]],
        'date' => [['fecha_pago' => '2020-01-01 10:00']],
        'payment method' => [['metodo_pago' => 'transferencia']],
        'transfer reference' => [['referencia' => 'ABC123']],
        'bank' => [['banco' => 'Banco Pichincha']],
    ]);

    it('lets a payment be confirmed and voided, but not reactivated', function () {
        $user = User::factory()->secretaria()->create();
        $payment = Payment::factory()->pendiente()->create();

        $payment->confirm($user);
        $payment->void($user, 'Cobro duplicado.');
        expect($payment->fresh()->estado)->toBe(PaymentStatus::Anulado);

        expect(failing(fn () => DB::update("UPDATE payments SET estado = 'pagado', anulado_por = NULL, anulado_en = NULL, motivo_anulacion = NULL WHERE id = ?", [$payment->id])))
            ->toThrow(QueryException::class, 'Un pago anulado no se puede reactivar');
    });
});

describe('fn_ingresos_por_periodo', function () {
    it('rejects an unknown grouping and a reversed range', function () {
        expect(failing(fn () => DB::select("SELECT * FROM fn_ingresos_por_periodo('2026-11-01', '2026-11-30', 'semana')")))
            ->toThrow(QueryException::class, 'Agrupación no válida');
        expect(failing(fn () => DB::select("SELECT * FROM fn_ingresos_por_periodo('2026-11-30', '2026-11-01', 'dia')")))
            ->toThrow(QueryException::class, 'anterior a la inicial');
    });

    it('counts a payment at the last second of the range and none after it', function () {
        Payment::factory()->create(['monto' => 10, 'fecha_pago' => '2026-11-30 23:59:59']);
        Payment::factory()->create(['monto' => 20, 'fecha_pago' => '2026-12-01 00:00:00']);

        $rows = DB::select("SELECT * FROM fn_ingresos_por_periodo('2026-11-15', '2026-11-30', 'mes')");

        expect($rows)->toHaveCount(1)
            ->and($rows[0]->periodo)->toBe('2026-11-01')
            ->and((float) $rows[0]->total_cobrado)->toBe(10.0);
    });
});

describe('trg_auditoria_inmutable', function () {
    it('never lets an audit entry be changed, deleted or truncated', function () {
        $entry = AuditLog::factory()->create(['accion' => 'login']);

        expect(failing(fn () => DB::update("UPDATE audit_logs SET accion = 'otra' WHERE id = ?", [$entry->id])))
            ->toThrow(QueryException::class, 'La bitácora de auditoría no se modifica');
        expect(failing(fn () => DB::delete('DELETE FROM audit_logs WHERE id = ?', [$entry->id])))
            ->toThrow(QueryException::class, 'La bitácora de auditoría no se modifica');
        expect(failing(fn () => DB::statement('TRUNCATE audit_logs')))
            ->toThrow(QueryException::class, 'La bitácora de auditoría no se modifica');

        expect(AuditLog::sole()->accion)->toBe('login');
    });

    it('still accepts new entries', function () {
        AuditLog::factory()->count(2)->create();

        expect(AuditLog::count())->toBe(2);
    });
});

describe('trg_clinico_sin_borrado', function () {
    it('never lets a clinical record be hard deleted', function (Model $model) {
        expect(failing(fn () => $model->forceDelete()))->toThrow(QueryException::class, 'Los registros clínicos no se eliminan');
        expect($model::withTrashed()->whereKey($model->getKey())->exists())->toBeTrue();
    })->with([
        'medical history' => fn () => MedicalHistory::factory()->create(),
        'consultation' => fn () => Consultation::factory()->create(),
        'pregnancy' => fn () => Pregnancy::factory()->create(),
        'prenatal control' => fn () => PrenatalControl::factory()->create(),
    ]);

    it('still lets a clinical record be soft deleted', function () {
        $consultation = Consultation::factory()->create();

        $consultation->delete();

        expect($consultation->fresh()->trashed())->toBeTrue();
    });

    it('lets an explicit maintenance transaction delete a record', function () {
        $consultation = Consultation::factory()->create();

        DB::transaction(function () use ($consultation) {
            DB::statement("SET LOCAL app.permitir_borrado = '1'");
            $consultation->forceDelete();
        });

        expect(Consultation::withTrashed()->count())->toBe(0);
    });
});

describe('appointments_sin_solape', function () {
    $book = fn (string $inicio, string $fin, string $estado = 'programada') => Appointment::factory()->create([
        'fecha' => '2026-11-03', 'hora_inicio' => $inicio, 'hora_fin' => $fin, 'estado' => $estado,
    ]);

    it('rejects a partial overlap the start index cannot see', function () use ($book) {
        $book('09:00', '10:00');

        expect(failing(fn () => $book('09:15', '09:45')))->toThrow(QueryException::class, 'appointments_sin_solape');
        expect(failing(fn () => $book('09:45', '10:15', 'atendida')))->toThrow(QueryException::class, 'appointments_sin_solape');
        expect(Appointment::count())->toBe(1);
    });

    it('accepts back-to-back appointments and overlaps with cancelled or missed ones', function () use ($book) {
        $book('09:00', '09:30');
        $book('09:30', '10:00');
        $book('09:00', '10:00', 'cancelada');
        $book('09:15', '09:45', 'no_asistio');

        expect(Appointment::count())->toBe(4);
    });

    it('rejects reactivating a cancelled appointment over a busy range', function () use ($book) {
        $cancelled = $book('09:00', '09:30', 'cancelada');
        $book('09:15', '09:45');

        expect(failing(fn () => DB::update("UPDATE appointments SET estado = 'programada' WHERE id = ?", [$cancelled->id])))
            ->toThrow(QueryException::class, 'appointments_sin_solape');
    });
});

/**
 * Remaining PostgreSQL objects of the report and availability migrations, called directly.
 */
describe('funciones de resumen, de horas y de cierre de caja', function () {
    it('counts each state of the appointments in a range, in a fixed order, zeros included', function () {
        Appointment::factory()->atendida()->create(['fecha' => '2026-11-02']);
        Appointment::factory()->atendida()->create(['fecha' => '2026-11-30']);
        Appointment::factory()->create(['fecha' => '2026-11-03']);
        Appointment::factory()->cancelada()->create(['fecha' => '2026-11-05']);
        Appointment::factory()->atendida()->create(['fecha' => '2026-12-01']);

        $rows = DB::select("SELECT * FROM fn_citas_por_estado('2026-11-01', '2026-11-30')");

        expect(collect($rows)->map(fn ($row) => [$row->estado, $row->cantidad])->all())->toBe([
            ['programada', 1],
            ['atendida', 2],
            ['no_asistio', 0],
            ['cancelada', 1],
        ]);

        $empty = DB::select("SELECT * FROM fn_citas_por_estado('2026-01-01', '2026-01-31')");

        expect(collect($empty)->pluck('cantidad')->all())->toBe([0, 0, 0, 0]);
    });

    it('summarizes a day with no activity as zeros, not nulls', function () {
        $summary = DB::selectOne("SELECT * FROM fn_resumen_dashboard('2026-11-10')");

        expect((int) $summary->citas_hoy)->toBe(0)
            ->and((int) $summary->citas_atendidas_hoy)->toBe(0)
            ->and((int) $summary->pacientes_activos)->toBe(0)
            ->and((float) $summary->ingresos_hoy)->toBe(0.0)
            ->and((float) $summary->ingresos_mes)->toBe(0.0)
            ->and((int) $summary->transferencias_pendientes)->toBe(0)
            ->and((float) $summary->monto_pendiente)->toBe(0.0);
    });

    it('counts the hours a block removes from the requested period only', function () {
        $admin = User::factory()->admin()->create();
        BusinessHour::create(['dia_semana' => 3, 'hora_inicio' => '09:00', 'hora_fin' => '13:00']);
        $block = ScheduleBlock::create([
            'tipo' => ScheduleBlockType::CierreConsultorio,
            'fecha_inicio' => '2026-11-02',
            'fecha_fin' => '2026-11-08',
            'motivo' => 'Congreso',
            'registrado_por' => $admin->id,
        ]);

        // Only Wednesday 2026-11-04 falls inside the period, with its 4 hours of business hours.
        $hours = DB::selectOne('SELECT fn_horas_de_bloqueo(?, ?, ?) AS horas', [$block->id, '2026-11-04', '2026-11-30'])->horas;
        $none = DB::selectOne('SELECT fn_horas_de_bloqueo(?, ?, ?) AS horas', [999999, '2026-11-01', '2026-11-30'])->horas;

        expect((float) $hours)->toBe(4.0)
            ->and((float) $none)->toBe(0.0);
    });

    it('closes an empty day with zeros and replaces the closing when the day is closed again', function () {
        $secretaria = User::factory()->secretaria()->create();

        DB::statement('CALL sp_cerrar_caja(?, ?, ?)', ['2026-11-05', $secretaria->id, '2026-11-05 18:00:00']);
        DB::statement('CALL sp_cerrar_caja(?, ?, ?)', ['2026-11-05', $secretaria->id, '2026-11-05 19:30:00']);

        $closings = DB::table('cash_closings')->where('fecha', '2026-11-05')->get();

        expect($closings)->toHaveCount(1)
            ->and((float) $closings[0]->total_cobrado)->toBe(0.0)
            ->and((int) $closings[0]->efectivo_cantidad)->toBe(0)
            ->and($closings[0]->cerrado_en)->toStartWith('2026-11-05 19:30:00');
    });
});

describe('fn_ingresos_por_servicio', function () {
    it('rejects a reversed range', function () {
        expect(failing(fn () => DB::select("SELECT * FROM fn_ingresos_por_servicio('2026-11-30', '2026-11-01')")))
            ->toThrow(QueryException::class, 'anterior a la inicial');
    });

    it('sums only the paid payments of the range per service, the largest total first, the last day included', function () {
        $consulta = Service::factory()->create(['nombre' => 'Consulta']);
        $ecografia = Service::factory()->create(['nombre' => 'Ecografía']);

        Payment::factory()->create(['service_id' => $consulta->id, 'monto' => 30, 'fecha_pago' => '2026-11-10 09:00:00']);
        Payment::factory()->create(['service_id' => $consulta->id, 'monto' => 25, 'fecha_pago' => '2026-11-30 23:59:59']);
        Payment::factory()->create(['service_id' => $ecografia->id, 'monto' => 60, 'fecha_pago' => '2026-11-15 12:00:00']);
        Payment::factory()->pendiente()->create(['service_id' => $ecografia->id, 'monto' => 999, 'fecha_pago' => '2026-11-15 12:00:00']);
        Payment::factory()->anulado()->create(['service_id' => $consulta->id, 'monto' => 999, 'fecha_pago' => '2026-11-15 12:00:00']);
        Payment::factory()->create(['service_id' => $consulta->id, 'monto' => 500, 'fecha_pago' => '2026-12-01 00:00:00']);

        $rows = DB::select("SELECT * FROM fn_ingresos_por_servicio('2026-11-01', '2026-11-30')");

        expect($rows)->toHaveCount(2)
            ->and($rows[0]->servicio)->toBe('Ecografía')
            ->and((float) $rows[0]->total)->toBe(60.0)
            ->and($rows[1]->servicio)->toBe('Consulta')
            ->and((int) $rows[1]->cantidad)->toBe(2)
            ->and((float) $rows[1]->total)->toBe(55.0);
    });
});
