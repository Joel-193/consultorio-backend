<?php

use App\Models\Appointment;
use App\Models\ConsultationType;
use App\Models\Patient;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * PostgreSQL objects of the `create_patient_and_appointment_report_functions` migration
 * (patients report RF22 and appointments report RF23), called directly. The endpoints that
 * use them are covered by `PatientsReportTest` and `AppointmentsReportTest`.
 */
function failingQuery(Closure $statement): Closure
{
    return fn () => DB::transaction($statement);
}

describe('fn_pacientes_por_periodo', function () {
    it('rejects an unknown grouping and a reversed range', function () {
        expect(failingQuery(fn () => DB::select("SELECT * FROM fn_pacientes_por_periodo('2026-11-01', '2026-11-30', 'semana')")))
            ->toThrow(QueryException::class, 'Agrupación no válida');
        expect(failingQuery(fn () => DB::select("SELECT * FROM fn_pacientes_por_periodo('2026-11-30', '2026-11-01', 'dia')")))
            ->toThrow(QueryException::class, 'anterior a la inicial');
    });

    it('returns one row per day even when nobody registered, with the running total', function () {
        Patient::factory()->create(['created_at' => '2026-10-20 10:00']);
        Patient::factory()->create(['created_at' => '2026-11-03 09:00']);
        Patient::factory()->create(['created_at' => '2026-11-03 17:30']);

        $rows = DB::select("SELECT * FROM fn_pacientes_por_periodo('2026-11-01', '2026-11-05', 'dia')");

        expect($rows)->toHaveCount(5)
            ->and(array_column($rows, 'nuevos'))->toBe([0, 0, 2, 0, 0])
            ->and(array_column($rows, 'acumulados'))->toBe([1, 1, 3, 3, 3]);
    });

    it('counts a patient at the last second of the range and none after it, and skips deleted ones', function () {
        Patient::factory()->create(['created_at' => '2026-11-30 23:59:59']);
        Patient::factory()->create(['created_at' => '2026-12-01 00:00:00']);
        Patient::factory()->create(['created_at' => '2026-11-10 10:00', 'deleted_at' => '2026-11-11 10:00']);

        $rows = DB::select("SELECT * FROM fn_pacientes_por_periodo('2026-11-15', '2026-11-30', 'mes')");

        expect($rows)->toHaveCount(1)
            ->and($rows[0]->periodo)->toBe('2026-11-01')
            ->and($rows[0]->nuevos)->toBe(1)
            ->and($rows[0]->acumulados)->toBe(1);
    });
});

describe('fn_pacientes_distribucion', function () {
    it('lists every category in a fixed order even without patients', function () {
        $rows = DB::select("SELECT * FROM fn_pacientes_distribucion('2026-11-10')");

        expect(array_map(fn ($row) => $row->dimension.':'.$row->categoria, $rows))->toBe([
            'estado_civil:soltera', 'estado_civil:casada', 'estado_civil:union_libre', 'estado_civil:divorciada',
            'estado_civil:viuda', 'estado_civil:sin_dato',
            'edad:0-17', 'edad:18-24', 'edad:25-34', 'edad:35-44', 'edad:45-54', 'edad:55+',
        ])->and(array_sum(array_column($rows, 'cantidad')))->toBe(0);
    });

    it('counts the active patients of the date by marital status and age on that date', function () {
        // 17 years old on 2026-11-10, and one who turns 18 that very day.
        Patient::factory()->create(['estado_civil' => 'soltera', 'fecha_nacimiento' => '2009-11-11', 'created_at' => '2026-01-10 10:00']);
        Patient::factory()->create(['estado_civil' => 'casada', 'fecha_nacimiento' => '2008-11-10', 'created_at' => '2026-01-10 10:00']);
        Patient::factory()->create(['estado_civil' => null, 'fecha_nacimiento' => '1990-05-05', 'created_at' => '2026-02-10 10:00']);
        // Registered after the date, and deleted: neither counts.
        Patient::factory()->create(['estado_civil' => 'soltera', 'fecha_nacimiento' => '1990-05-05', 'created_at' => '2026-11-11 10:00']);
        Patient::factory()->create(['estado_civil' => 'viuda', 'fecha_nacimiento' => '1960-01-01', 'created_at' => '2026-02-10 10:00', 'deleted_at' => '2026-03-01 10:00']);

        $rows = collect(DB::select("SELECT * FROM fn_pacientes_distribucion('2026-11-10')"))
            ->mapWithKeys(fn ($row) => [$row->dimension.':'.$row->categoria => $row->cantidad]);

        expect($rows['estado_civil:soltera'])->toBe(1)
            ->and($rows['estado_civil:casada'])->toBe(1)
            ->and($rows['estado_civil:sin_dato'])->toBe(1)
            ->and($rows['estado_civil:viuda'])->toBe(0)
            ->and($rows['edad:0-17'])->toBe(1)
            ->and($rows['edad:18-24'])->toBe(1)
            ->and($rows['edad:35-44'])->toBe(1);
    });
});

describe('fn_citas_por_periodo', function () {
    it('rejects an unknown grouping and a reversed range', function () {
        expect(failingQuery(fn () => DB::select("SELECT * FROM fn_citas_por_periodo('2026-11-01', '2026-11-30', 'semana')")))
            ->toThrow(QueryException::class, 'Agrupación no válida');
        expect(failingQuery(fn () => DB::select("SELECT * FROM fn_citas_por_periodo('2026-11-30', '2026-11-01', 'dia')")))
            ->toThrow(QueryException::class, 'anterior a la inicial');
    });

    it('counts per state and per day with a row for every day', function () {
        Appointment::factory()->create(['fecha' => '2026-11-02', 'hora_inicio' => '09:00', 'hora_fin' => '09:30']);
        Appointment::factory()->atendida()->create(['fecha' => '2026-11-02', 'hora_inicio' => '10:00', 'hora_fin' => '10:30']);
        Appointment::factory()->noAsistio()->create(['fecha' => '2026-11-04', 'hora_inicio' => '09:00', 'hora_fin' => '09:30']);
        Appointment::factory()->cancelada()->create(['fecha' => '2026-11-04', 'hora_inicio' => '10:00', 'hora_fin' => '10:30']);
        Appointment::factory()->create(['fecha' => '2026-12-01', 'hora_inicio' => '09:00', 'hora_fin' => '09:30']);

        $rows = DB::select("SELECT * FROM fn_citas_por_periodo('2026-11-01', '2026-11-05', 'dia')");

        expect($rows)->toHaveCount(5)
            ->and(array_column($rows, 'total'))->toBe([0, 2, 0, 2, 0])
            ->and([$rows[1]->programadas, $rows[1]->atendidas])->toBe([1, 1])
            ->and([$rows[3]->no_asistio, $rows[3]->canceladas])->toBe([1, 1]);
    });

    it('groups by month and keeps the appointments inside the range only', function () {
        Appointment::factory()->create(['fecha' => '2026-11-20', 'hora_inicio' => '09:00', 'hora_fin' => '09:30']);
        Appointment::factory()->create(['fecha' => '2026-11-05', 'hora_inicio' => '09:00', 'hora_fin' => '09:30']);

        $rows = DB::select("SELECT * FROM fn_citas_por_periodo('2026-11-10', '2026-11-30', 'mes')");

        expect($rows)->toHaveCount(1)->and($rows[0]->total)->toBe(1);
    });
});

describe('fn_citas_por_tipo', function () {
    it('groups by consultation type, the busiest first, and names the appointments without type', function () {
        $control = ConsultationType::factory()->create(['nombre' => 'Control prenatal']);
        $eco = ConsultationType::factory()->create(['nombre' => 'Ecografía']);
        Appointment::factory()->create(['consultation_type_id' => $control->id, 'fecha' => '2026-11-02', 'hora_inicio' => '09:00', 'hora_fin' => '09:30']);
        Appointment::factory()->atendida()->create(['consultation_type_id' => $control->id, 'fecha' => '2026-11-03', 'hora_inicio' => '09:00', 'hora_fin' => '09:30']);
        Appointment::factory()->noAsistio()->create(['consultation_type_id' => $eco->id, 'fecha' => '2026-11-04', 'hora_inicio' => '09:00', 'hora_fin' => '09:30']);
        Appointment::factory()->create(['fecha' => '2026-11-05', 'hora_inicio' => '09:00', 'hora_fin' => '09:30']);

        $rows = DB::select("SELECT * FROM fn_citas_por_tipo('2026-11-01', '2026-11-30')");

        expect(array_column($rows, 'tipo'))->toBe(['Control prenatal', 'Ecografía', 'Sin tipo de consulta'])
            ->and($rows[0]->total)->toBe(2)
            ->and($rows[2]->tipo_id)->toBeNull();
    });

    it('returns nothing for a period without appointments', function () {
        expect(DB::select("SELECT * FROM fn_citas_por_tipo('2026-11-01', '2026-11-30')"))->toBe([]);
    });
});
