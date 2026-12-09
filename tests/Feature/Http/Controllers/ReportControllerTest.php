<?php

use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPDF;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-11-10 18:00');
    Sanctum::actingAs(User::factory()->medico()->create());
});

it('reports the income of a month day by day up to today', function () {
    $consulta = Service::factory()->create(['nombre' => 'Consulta']);
    $eco = Service::factory()->create(['nombre' => 'Ecografía']);
    Payment::factory()->for($consulta)->create(['monto' => 40, 'fecha_pago' => '2026-11-03 09:00']);
    Payment::factory()->for($consulta)->transferencia()->create(['monto' => 40, 'fecha_pago' => '2026-11-03 10:00']);
    Payment::factory()->for($eco)->create(['monto' => 60, 'fecha_pago' => '2026-11-10 09:00']);
    Payment::factory()->for($eco)->pendiente()->create(['monto' => 60, 'fecha_pago' => '2026-11-10 10:00']);
    Payment::factory()->for($eco)->anulado()->create(['monto' => 60, 'fecha_pago' => '2026-11-10 11:00']);
    Payment::factory()->create(['monto' => 500, 'fecha_pago' => '2026-10-31 18:00']);

    $this->getJson('/api/reports/payments?period=month&year=2026&month=11')
        ->assertOk()
        ->assertJsonPath('data.desde', '2026-11-01')
        ->assertJsonPath('data.hasta', '2026-11-10')
        ->assertJsonPath('data.agrupacion', 'dia')
        ->assertJsonCount(10, 'data.filas')
        ->assertJsonPath('data.filas.2', [
            'periodo' => '2026-11-03',
            'efectivo_cantidad' => 1, 'efectivo_total' => 40,
            'transferencias_cantidad' => 1, 'transferencias_total' => 40,
            'pendientes_cantidad' => 0, 'pendientes_total' => 0,
            'anulados_cantidad' => 0, 'total_cobrado' => 80,
        ])
        ->assertJsonPath('data.filas.0.total_cobrado', 0)
        ->assertJsonPath('data.totales.total_cobrado', 140)
        ->assertJsonPath('data.totales.pendientes_total', 60)
        ->assertJsonPath('data.totales.anulados_cantidad', 1)
        ->assertJsonPath('data.por_servicio.0.servicio', 'Consulta')
        ->assertJsonPath('data.por_servicio.0.total', 80)
        ->assertJsonPath('data.por_servicio.1', ['service_id' => $eco->id, 'servicio' => 'Ecografía', 'cantidad' => 1, 'total' => 60]);
});

it('reports the income of a year month by month', function () {
    Payment::factory()->create(['monto' => 25.5, 'fecha_pago' => '2026-01-15 09:00']);
    Payment::factory()->create(['monto' => 30, 'fecha_pago' => '2026-11-02 09:00']);
    Payment::factory()->create(['monto' => 70, 'fecha_pago' => '2025-12-31 09:00']);

    $this->getJson('/api/reports/payments?period=year&year=2026')
        ->assertOk()
        ->assertJsonPath('data.agrupacion', 'mes')
        ->assertJsonPath('data.mes', null)
        ->assertJsonCount(11, 'data.filas')
        ->assertJsonPath('data.filas.0.periodo', '2026-01-01')
        ->assertJsonPath('data.filas.0.total_cobrado', 25.5)
        ->assertJsonPath('data.filas.10.total_cobrado', 30)
        ->assertJsonPath('data.totales.total_cobrado', 55.5);
});

it('validates the period of the report', function (string $query, string $field, string $message) {
    $this->getJson("/api/reports/payments?{$query}")
        ->assertUnprocessable()
        ->assertJsonPath("errors.{$field}.0", $message);
})->with([
    'unknown period' => ['period=week&year=2026', 'period', 'El período debe ser mes o año.'],
    'missing month' => ['period=month&year=2026', 'month', 'Elija el mes del reporte.'],
    'future month' => ['period=month&year=2026&month=12', 'month', 'No se puede consultar un mes que aún no empieza.'],
    'future year' => ['period=year&year=2027', 'year', 'No se puede consultar un año que aún no empieza.'],
]);

it('lets the administrator and the physician see the income report and print it', function (string $role) {
    Sanctum::actingAs(User::factory()->{$role}()->create());
    Payment::factory()->create(['monto' => 30, 'fecha_pago' => '2026-11-02 09:00']);

    $this->getJson('/api/reports/payments?period=year&year=2026')->assertOk();
    $this->get('/api/reports/payments/pdf?period=month&year=2026&month=11')
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
})->with(['admin', 'medico']);

it('keeps the income report from the secretary, who sees the payments themselves (B-08)', function () {
    Sanctum::actingAs(User::factory()->secretaria()->create());

    $this->getJson('/api/reports/payments?period=year&year=2026')->assertForbidden();
    $this->get('/api/reports/payments/pdf?period=month&year=2026&month=11')->assertForbidden();
});

it('leaves out the days without payments from the PDF when asked', function (string $query, array $days, bool $note) {
    Payment::factory()->create(['monto' => 30, 'fecha_pago' => '2026-11-02 09:00']);
    Payment::factory()->pendiente()->create(['monto' => 20, 'fecha_pago' => '2026-11-05 09:00']);
    $pdf = Mockery::mock(DomPDF::class);
    $pdf->shouldReceive('setPaper')->andReturnSelf();
    $pdf->shouldReceive('stream')->andReturn(response('%PDF', 200, ['Content-Type' => 'application/pdf']));
    Pdf::shouldReceive('loadView')
        ->once()
        ->withArgs(fn (string $view, array $data) => $view === 'reports.payments'
            && array_column($data['reporte']['filas'], 'periodo') === $days
            && $data['reporte']['totales']['total_cobrado'] === 30.0
            && $data['sin_vacios'] === $note)
        ->andReturn($pdf);

    $this->get("/api/reports/payments/pdf?period=month&year=2026&month=11{$query}")->assertOk();
})->with([
    'without empty days' => ['&sin_vacios=1', ['2026-11-02', '2026-11-05'], true],
    'every day' => ['', array_map(fn (int $day) => sprintf('2026-11-%02d', $day), range(1, 10)), false],
]);

it('requires a session', function () {
    auth()->forgetGuards();

    $this->getJson('/api/reports/payments?period=year&year=2026')->assertUnauthorized();
    $this->getJson('/api/dashboard')->assertUnauthorized();
});
