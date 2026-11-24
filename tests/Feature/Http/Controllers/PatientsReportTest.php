<?php

use App\Models\Patient;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPDF;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-11-10 18:00');
    Sanctum::actingAs(User::factory()->medico()->create());
});

it('reports the patients registered in a month day by day up to today', function () {
    Patient::factory()->create(['created_at' => '2026-10-31 18:00']);
    Patient::factory()->count(2)->create(['created_at' => '2026-11-03 09:00']);
    Patient::factory()->create(['created_at' => '2026-11-10 08:00']);
    Patient::factory()->create(['created_at' => '2026-11-04 08:00', 'deleted_at' => '2026-11-05 08:00']);

    $this->getJson('/api/reports/patients?period=month&year=2026&month=11')
        ->assertOk()
        ->assertJsonPath('data.desde', '2026-11-01')
        ->assertJsonPath('data.hasta', '2026-11-10')
        ->assertJsonPath('data.agrupacion', 'dia')
        ->assertJsonCount(10, 'data.filas')
        ->assertJsonPath('data.filas.0', ['periodo' => '2026-11-01', 'nuevos' => 0, 'acumulados' => 1])
        ->assertJsonPath('data.filas.2', ['periodo' => '2026-11-03', 'nuevos' => 2, 'acumulados' => 3])
        ->assertJsonPath('data.filas.9', ['periodo' => '2026-11-10', 'nuevos' => 1, 'acumulados' => 4])
        ->assertJsonPath('data.totales', ['nuevos' => 3, 'total_activos' => 4]);
});

it('reports the patients of a year month by month', function () {
    Patient::factory()->create(['created_at' => '2025-12-31 10:00']);
    Patient::factory()->create(['created_at' => '2026-01-15 10:00']);
    Patient::factory()->count(2)->create(['created_at' => '2026-11-02 10:00']);

    $this->getJson('/api/reports/patients?period=year&year=2026')
        ->assertOk()
        ->assertJsonPath('data.agrupacion', 'mes')
        ->assertJsonPath('data.mes', null)
        ->assertJsonCount(11, 'data.filas')
        ->assertJsonPath('data.filas.0', ['periodo' => '2026-01-01', 'nuevos' => 1, 'acumulados' => 2])
        ->assertJsonPath('data.filas.10', ['periodo' => '2026-11-01', 'nuevos' => 2, 'acumulados' => 4])
        ->assertJsonPath('data.totales', ['nuevos' => 3, 'total_activos' => 4]);
});

it('distributes the active patients by marital status and age without leaking personal data', function () {
    Patient::factory()->create(['estado_civil' => 'soltera', 'fecha_nacimiento' => '2000-01-01', 'created_at' => '2026-02-01 10:00']);
    Patient::factory()->create(['estado_civil' => 'casada', 'fecha_nacimiento' => '1985-06-01', 'created_at' => '2026-02-01 10:00']);
    Patient::factory()->create(['estado_civil' => null, 'fecha_nacimiento' => '1960-06-01', 'created_at' => '2026-02-01 10:00']);

    $response = $this->getJson('/api/reports/patients?period=month&year=2026&month=11')->assertOk();

    expect($response->json('data.por_estado_civil'))->toHaveCount(6)
        ->and(collect($response->json('data.por_estado_civil'))->firstWhere('categoria', 'casada')['cantidad'])->toBe(1)
        ->and(collect($response->json('data.por_estado_civil'))->firstWhere('categoria', 'sin_dato')['cantidad'])->toBe(1)
        ->and($response->json('data.por_edad'))->toHaveCount(6)
        ->and(collect($response->json('data.por_edad'))->firstWhere('categoria', '25-34')['cantidad'])->toBe(1)
        ->and(collect($response->json('data.por_edad'))->firstWhere('categoria', '35-44')['cantidad'])->toBe(1)
        ->and(collect($response->json('data.por_edad'))->firstWhere('categoria', '55+')['cantidad'])->toBe(1);
    $response->assertJsonMissingPath('data.filas.0.nombres')->assertJsonMissingPath('data.pacientes');
});

it('answers a month without registrations with zeros and every category', function () {
    $this->getJson('/api/reports/patients?period=month&year=2026&month=11')
        ->assertOk()
        ->assertJsonPath('data.totales', ['nuevos' => 0, 'total_activos' => 0])
        ->assertJsonPath('data.filas.0.nuevos', 0)
        ->assertJsonCount(6, 'data.por_estado_civil')
        ->assertJsonCount(6, 'data.por_edad');
});

it('validates the period of the report', function (string $query, string $field, string $message) {
    $this->getJson("/api/reports/patients?{$query}")
        ->assertUnprocessable()
        ->assertJsonPath("errors.{$field}.0", $message);
})->with([
    'unknown period' => ['period=week&year=2026', 'period', 'El período debe ser mes o año.'],
    'missing month' => ['period=month&year=2026', 'month', 'Elija el mes del reporte.'],
    'future month' => ['period=month&year=2026&month=12', 'month', 'No se puede consultar un mes que aún no empieza.'],
    'future year' => ['period=year&year=2027', 'year', 'No se puede consultar un año que aún no empieza.'],
]);

it('lets every role see the report and print it', function (string $role) {
    Sanctum::actingAs(User::factory()->{$role}()->create());
    Patient::factory()->create(['created_at' => '2026-11-02 09:00']);

    $this->getJson('/api/reports/patients?period=year&year=2026')->assertOk();
    $this->get('/api/reports/patients/pdf?period=month&year=2026&month=11')
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
})->with(['admin', 'medico', 'secretaria']);

it('leaves out the days without registrations from the PDF when asked', function (string $query, array $days, bool $note) {
    Patient::factory()->create(['created_at' => '2026-11-02 09:00']);
    Patient::factory()->create(['created_at' => '2026-11-05 09:00']);
    $pdf = Mockery::mock(DomPDF::class);
    $pdf->shouldReceive('setPaper')->andReturnSelf();
    $pdf->shouldReceive('stream')->andReturn(response('%PDF', 200, ['Content-Type' => 'application/pdf']));
    Pdf::shouldReceive('loadView')
        ->once()
        ->withArgs(fn (string $view, array $data) => $view === 'reports.patients'
            && array_column($data['reporte']['filas'], 'periodo') === $days
            && $data['reporte']['totales']['nuevos'] === 2
            && $data['sin_vacios'] === $note)
        ->andReturn($pdf);

    $this->get("/api/reports/patients/pdf?period=month&year=2026&month=11{$query}")->assertOk();
})->with([
    'without empty days' => ['&sin_vacios=1', ['2026-11-02', '2026-11-05'], true],
    'every day' => ['', array_map(fn (int $day) => sprintf('2026-11-%02d', $day), range(1, 10)), false],
]);

it('requires a session', function () {
    auth()->forgetGuards();

    $this->getJson('/api/reports/patients?period=year&year=2026')->assertUnauthorized();
    $this->getJson('/api/reports/patients/pdf?period=year&year=2026')->assertUnauthorized();
});
