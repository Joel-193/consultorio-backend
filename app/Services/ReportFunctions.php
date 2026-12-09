<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Calls to the PostgreSQL report objects (see the `create_report_functions_and_payments_trigger`
 * migration). Amounts come back as floats and counters as integers.
 */
class ReportFunctions
{
    /**
     * Columns of `fn_ingresos_por_periodo` that hold money.
     *
     * @var list<string>
     */
    public const array MONEY = ['efectivo_total', 'transferencias_total', 'pendientes_total', 'total_cobrado'];

    /**
     * Income per day or per month between two dates, one row per period even without payments.
     *
     * @param  'dia'|'mes'  $grouping
     * @return list<array{periodo: string, efectivo_cantidad: int, efectivo_total: float, transferencias_cantidad: int, transferencias_total: float, pendientes_cantidad: int, pendientes_total: float, anulados_cantidad: int, total_cobrado: float}>
     */
    public function incomeByPeriod(CarbonInterface $from, CarbonInterface $to, string $grouping): array
    {
        $rows = DB::select('SELECT * FROM fn_ingresos_por_periodo(?, ?, ?)', [$from->toDateString(), $to->toDateString(), $grouping]);

        return array_map(fn (object $row): array => $this->cast((array) $row, self::MONEY), $rows);
    }

    /**
     * Paid payments between two dates per service, the largest total first.
     *
     * @return list<array{service_id: int, servicio: string, cantidad: int, total: float}>
     */
    public function incomeByService(CarbonInterface $from, CarbonInterface $to): array
    {
        $rows = DB::select('SELECT * FROM fn_ingresos_por_servicio(?, ?)', [$from->toDateString(), $to->toDateString()]);

        return array_map(fn (object $row): array => [
            'service_id' => (int) $row->service_id,
            'servicio' => $row->servicio,
            'cantidad' => (int) $row->cantidad,
            'total' => (float) $row->total,
        ], $rows);
    }

    /**
     * Appointments between two dates per state, always the four states in the same order.
     *
     * @return list<array{estado: string, cantidad: int}>
     */
    public function appointmentsByState(CarbonInterface $from, CarbonInterface $to): array
    {
        $rows = DB::select('SELECT * FROM fn_citas_por_estado(?, ?)', [$from->toDateString(), $to->toDateString()]);

        return array_map(fn (object $row): array => ['estado' => $row->estado, 'cantidad' => (int) $row->cantidad], $rows);
    }

    /**
     * Patients registered per day or per month and the running total, one row per period.
     *
     * @param  'dia'|'mes'  $grouping
     * @return list<array{periodo: string, nuevos: int, acumulados: int}>
     */
    public function patientsByPeriod(CarbonInterface $from, CarbonInterface $to, string $grouping): array
    {
        $rows = DB::select('SELECT * FROM fn_pacientes_por_periodo(?, ?, ?)', [$from->toDateString(), $to->toDateString(), $grouping]);

        return array_map(fn (object $row): array => $this->cast((array) $row, []), $rows);
    }

    /**
     * Active patients on a date per marital status and per age range, always every category in the same order.
     *
     * @return array{estado_civil: list<array{categoria: string, cantidad: int}>, edad: list<array{categoria: string, cantidad: int}>}
     */
    public function patientsDistribution(CarbonInterface $date): array
    {
        $distribution = ['estado_civil' => [], 'edad' => []];

        foreach (DB::select('SELECT * FROM fn_pacientes_distribucion(?)', [$date->toDateString()]) as $row) {
            $distribution[$row->dimension][] = ['categoria' => $row->categoria, 'cantidad' => (int) $row->cantidad];
        }

        return $distribution;
    }

    /**
     * Appointments per day or per month and per state, one row per period even without appointments.
     *
     * @param  'dia'|'mes'  $grouping
     * @return list<array{periodo: string, programadas: int, atendidas: int, no_asistio: int, canceladas: int, total: int}>
     */
    public function appointmentsByPeriod(CarbonInterface $from, CarbonInterface $to, string $grouping): array
    {
        $rows = DB::select('SELECT * FROM fn_citas_por_periodo(?, ?, ?)', [$from->toDateString(), $to->toDateString(), $grouping]);

        return array_map(fn (object $row): array => $this->cast((array) $row, []), $rows);
    }

    /**
     * Appointments of a period per consultation type and per state, the busiest type first.
     *
     * @return list<array{tipo_id: int|null, tipo: string, programadas: int, atendidas: int, no_asistio: int, canceladas: int, total: int}>
     */
    public function appointmentsByType(CarbonInterface $from, CarbonInterface $to): array
    {
        $rows = DB::select('SELECT * FROM fn_citas_por_tipo(?, ?)', [$from->toDateString(), $to->toDateString()]);

        return array_map(fn (object $row): array => [
            'tipo_id' => $row->tipo_id === null ? null : (int) $row->tipo_id,
            'tipo' => $row->tipo,
            'programadas' => (int) $row->programadas,
            'atendidas' => (int) $row->atendidas,
            'no_asistio' => (int) $row->no_asistio,
            'canceladas' => (int) $row->canceladas,
            'total' => (int) $row->total,
        ], $rows);
    }

    /**
     * Counters of a day and of its month for the dashboard.
     *
     * @return array<string, int|float>
     */
    public function dashboardSummary(CarbonInterface $date): array
    {
        $row = (array) DB::selectOne('SELECT * FROM fn_resumen_dashboard(?)', [$date->toDateString()]);

        return $this->cast($row, ['ingresos_hoy', 'ingresos_mes', 'monto_pendiente']);
    }

    /**
     * Save the snapshot of a day's cash closing (replaces an earlier closing of that day).
     */
    public function closeCash(CarbonInterface $date, User $user): void
    {
        DB::statement('CALL sp_cerrar_caja(?, ?, ?)', [$date->toDateString(), $user->id, now()->toDateTimeString()]);
    }

    /**
     * PostgreSQL returns numerics as strings: money becomes float and counters int.
     *
     * @param  array<string, mixed>  $row
     * @param  list<string>  $money
     * @return array<string, mixed>
     */
    private function cast(array $row, array $money): array
    {
        foreach ($row as $column => $value) {
            if ($column !== 'periodo') {
                $row[$column] = in_array($column, $money, true) ? (float) $value : (int) $value;
            }
        }

        return $row;
    }

    /**
     * Hours of the shifts and hours blocked by closures and absences per day, or per month
     * (`fn_disponibilidad_por_dia` grouped in SQL).
     *
     * @param  'dia'|'mes'  $grouping
     * @return list<array{periodo: string, horas_turno: float, horas_cierre: float, horas_ausencia: float}>
     */
    public function availability(CarbonInterface $from, CarbonInterface $to, string $grouping): array
    {
        $period = $grouping === 'dia' ? 'fecha' : "date_trunc('month', fecha)::date";
        $rows = DB::select(
            "SELECT {$period} AS periodo, sum(horas_turno) AS horas_turno, sum(horas_cierre) AS horas_cierre, sum(horas_ausencia) AS horas_ausencia
            FROM fn_disponibilidad_por_dia(?, ?) GROUP BY 1 ORDER BY 1",
            [$from->toDateString(), $to->toDateString()],
        );

        return array_map(fn (object $row): array => [
            'periodo' => (string) $row->periodo,
            'horas_turno' => (float) $row->horas_turno,
            'horas_cierre' => (float) $row->horas_cierre,
            'horas_ausencia' => (float) $row->horas_ausencia,
        ], $rows);
    }

    /**
     * Shift hours that one block covers between two dates (`fn_horas_de_bloqueo`).
     */
    public function blockHours(int $blockId, CarbonInterface $from, CarbonInterface $to): float
    {
        return (float) DB::selectOne('SELECT fn_horas_de_bloqueo(?, ?, ?) AS horas', [$blockId, $from->toDateString(), $to->toDateString()])->horas;
    }
}
