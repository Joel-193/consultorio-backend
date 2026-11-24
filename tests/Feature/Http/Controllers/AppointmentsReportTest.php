<?php

use App\Models\Appointment;
use App\Models\ConsultationType;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPDF;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-11-10 18:00');
    Sanctum::actingAs(User::factory()->medico()->create());
});

/**
 * One appointment on a day. Each one gets its own hour so the agenda never sees two overlapping.
 */
function appointmentOn(string $date, string $state = 'programada', ?ConsultationType $type = null, string $start = '09:00'): Appointment
{
    return Appointment::factory()->create([
        'fecha' => $date,
        'estado' => $state,
        'consultation_type_id' => $type?->id,
        'hora_inicio' => $start,
        'hora_fin' => sprintf('%02d:30', (int) substr($start, 0, 2)),
    ]);
}

it('reports the appointments of a month per day and per state up to the end of the month', function () {
    appointmentOn('2026-11-02', 'atendida');
    appointmentOn('2026-11-02', 'no_asistio', start: '10:00');
    appointmentOn('2026-11-02', 'cancelada', start: '11:00');
    appointmentOn('2026-11-20', 'programada');
    appointmentOn('2026-12-01', 'programada');

    $this->getJson('/api/reports/appointments?period=month&year=2026&month=11')
        ->assertOk()
        ->assertJsonPath('data.desde', '2026-11-01')
        ->assertJsonPath('data.hasta', '2026-11-30')
        ->assertJsonPath('data.agrupacion', 'dia')
        ->assertJsonCount(30, 'data.filas')
        ->assertJsonPath('data.filas.1', [
            'periodo' => '2026-11-02', 'programadas' => 0, 'atendidas' => 1, 'no_asistio' => 1, 'canceladas' => 1, 'total' => 3,
        ])
        ->assertJsonPath('data.filas.19.programadas', 1)
        ->assertJsonPath('data.totales', [
            'programadas' => 1, 'atendidas' => 1, 'no_asistio' => 1, 'canceladas' => 1, 'total' => 4, 'tasa_inasistencia' => 50,
        ]);
});

it('reports the appointments of a year month by month', function () {
    appointmentOn('2026-01-15', 'atendida');
    appointmentOn('2026-11-02', 'no_asistio');
    appointmentOn('2025-12-31', 'atendida');

    $this->getJson('/api/reports/appointments?period=year&year=2026')
        ->assertOk()
        ->assertJsonPath('data.agrupacion', 'mes')
        ->assertJsonPath('data.mes', null)
        ->assertJsonCount(12, 'data.filas')
        ->assertJsonPath('data.filas.0.atendidas', 1)
        ->assertJsonPath('data.filas.10.no_asistio', 1)
        ->assertJsonPath('data.totales.total', 2);
});

it('computes the no-show rate only over the resolved appointments', function () {
    appointmentOn('2026-11-02', 'atendida');
    appointmentOn('2026-11-03', 'atendida');
    appointmentOn('2026-11-04', 'atendida');
    appointmentOn('2026-11-05', 'no_asistio');
    appointmentOn('2026-11-06', 'cancelada');
    appointmentOn('2026-11-25', 'programada');

    $this->getJson('/api/reports/appointments?period=month&year=2026&month=11')
        ->assertOk()
        ->assertJsonPath('data.totales.tasa_inasistencia', 25);
});

it('leaves the no-show rate empty when nothing was resolved', function () {
    appointmentOn('2026-11-25', 'programada');

    $this->getJson('/api/reports/appointments?period=month&year=2026&month=11')
        ->assertOk()
        ->assertJsonPath('data.totales.tasa_inasistencia', null);
    $this->getJson('/api/reports/appointments?period=month&year=2026&month=10')
        ->assertOk()
        ->assertJsonPath('data.totales.total', 0)
        ->assertJsonPath('data.totales.tasa_inasistencia', null)
        ->assertJsonPath('data.por_tipo', []);
});

it('breaks the appointments down by consultation type', function () {
    $control = ConsultationType::factory()->create(['nombre' => 'Control prenatal']);
    $eco = ConsultationType::factory()->create(['nombre' => 'Ecografía']);
    appointmentOn('2026-11-02', 'atendida', $control);
    appointmentOn('2026-11-03', 'no_asistio', $control);
    appointmentOn('2026-11-04', 'atendida', $eco);
    appointmentOn('2026-11-05', 'atendida');

    $this->getJson('/api/reports/appointments?period=month&year=2026&month=11')
        ->assertOk()
        ->assertJsonCount(3, 'data.por_tipo')
        ->assertJsonPath('data.por_tipo.0', [
            'tipo_id' => $control->id, 'tipo' => 'Control prenatal',
            'programadas' => 0, 'atendidas' => 1, 'no_asistio' => 1, 'canceladas' => 0, 'total' => 2, 'tasa_inasistencia' => 50,
        ])
        ->assertJsonPath('data.por_tipo.2.tipo', 'Sin tipo de consulta')
        ->assertJsonPath('data.por_tipo.2.tipo_id', null);
});

it('does not list patients nor appointments', function () {
    appointmentOn('2026-11-02', 'atendida');

    $this->getJson('/api/reports/appointments?period=month&year=2026&month=11')
        ->assertOk()
        ->assertJsonMissingPath('data.citas')
        ->assertJsonMissingPath('data.filas.1.patient_id');
});

it('validates the period of the report and accepts a month still to come', function (string $query, string $field, string $message) {
    $this->getJson("/api/reports/appointments?{$query}")
        ->assertUnprocessable()
        ->assertJsonPath("errors.{$field}.0", $message);
})->with([
    'unknown period' => ['period=week&year=2026', 'period', 'El período debe ser mes o año.'],
    'missing month' => ['period=month&year=2026', 'month', 'Elija el mes del reporte.'],
    'year too far' => ['period=year&year=2028', 'year', 'No se puede consultar un año posterior al próximo.'],
]);

it('accepts the months ahead because appointments are scheduled in advance', function () {
    appointmentOn('2027-01-12', 'programada');

    $this->getJson('/api/reports/appointments?period=month&year=2027&month=1')
        ->assertOk()
        ->assertJsonPath('data.hasta', '2027-01-31')
        ->assertJsonPath('data.totales.programadas', 1);
});

it('lets every role see the report and print it', function (string $role) {
    Sanctum::actingAs(User::factory()->{$role}()->create());
    appointmentOn('2026-11-02', 'atendida');

    $this->getJson('/api/reports/appointments?period=year&year=2026')->assertOk();
    $this->get('/api/reports/appointments/pdf?period=month&year=2026&month=11')
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
})->with(['admin', 'medico', 'secretaria']);

it('leaves out the days without appointments from the PDF when asked', function (string $query, int $rows, bool $note) {
    appointmentOn('2026-11-02', 'atendida');
    appointmentOn('2026-11-05', 'no_asistio');
    $pdf = Mockery::mock(DomPDF::class);
    $pdf->shouldReceive('setPaper')->andReturnSelf();
    $pdf->shouldReceive('stream')->andReturn(response('%PDF', 200, ['Content-Type' => 'application/pdf']));
    Pdf::shouldReceive('loadView')
        ->once()
        ->withArgs(fn (string $view, array $data) => $view === 'reports.appointments'
            && count($data['reporte']['filas']) === $rows
            && $data['reporte']['totales']['total'] === 2
            && $data['sin_vacios'] === $note)
        ->andReturn($pdf);

    $this->get("/api/reports/appointments/pdf?period=month&year=2026&month=11{$query}")->assertOk();
})->with([
    'without empty days' => ['&sin_vacios=1', 2, true],
    'every day' => ['', 30, false],
]);

it('requires a session', function () {
    auth()->forgetGuards();

    $this->getJson('/api/reports/appointments?period=year&year=2026')->assertUnauthorized();
    $this->getJson('/api/reports/appointments/pdf?period=year&year=2026')->assertUnauthorized();
});
