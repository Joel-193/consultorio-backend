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
