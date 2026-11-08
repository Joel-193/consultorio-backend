<?php

use App\Models\ScheduleBlock;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-11-08 09:00'); // Sunday
    $this->admin = User::factory()->admin()->create();
    $this->medico = User::factory()->medico()->create();
    $this->secretaria = User::factory()->secretaria()->create();
});

function blockIds(string $query): array
{
    return test()->getJson("/api/schedule/blocks?{$query}")->assertOk()->json('data.*.id');
}

describe('maximum length of a physician absence', function () {
    it('accepts an absence of exactly one month and rejects a longer one', function () {
        Sanctum::actingAs($this->medico);

        $this->postJson('/api/schedule/blocks', ['fecha_inicio' => '2026-11-10', 'fecha_fin' => '2026-12-10', 'motivo' => 'Congreso'])->assertCreated();

        $this->postJson('/api/schedule/blocks', ['fecha_inicio' => '2026-11-10', 'fecha_fin' => '2026-12-11', 'motivo' => 'Viaje'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['fecha_fin' => 'Un bloqueo no puede durar más de 1 mes.']);
    });

    it('also applies when editing an absence, but never to the admin closures', function () {
        $absence = ScheduleBlock::factory()->ausencia($this->medico)->create(['fecha_inicio' => '2026-11-20', 'fecha_fin' => '2026-11-21']);
        Sanctum::actingAs($this->medico);
        $this->putJson("/api/schedule/blocks/{$absence->id}", ['fecha_inicio' => '2026-11-20', 'fecha_fin' => '2027-01-05', 'motivo' => 'X'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['fecha_fin' => 'Un bloqueo no puede durar más de 1 mes.']);

        Sanctum::actingAs($this->admin);
        $this->postJson('/api/schedule/blocks', ['fecha_inicio' => '2026-12-01', 'fecha_fin' => '2027-02-28', 'motivo' => 'Remodelación'])->assertCreated();
    });

    it('exposes the limit to the frontend', function () {
        Sanctum::actingAs($this->secretaria);

        $this->getJson('/api/schedule/settings')
            ->assertOk()
            ->assertJsonPath('data.max_duracion_bloqueo_medico_meses', ScheduleBlock::MAX_DURACION_BLOQUEO_MEDICO_MESES)
            ->assertJsonPath('data.max_turnos_por_dia', 8);
    });
});

describe('secretary absences panel', function () {
    it('gives the secretary the physician absences of today, the next 7 days or the current month', function () {
        $today = ScheduleBlock::factory()->ausencia($this->medico)->parcial('10:00', '11:00')->create(['fecha_inicio' => '2026-11-08', 'fecha_fin' => '2026-11-08']);
        $tomorrow = ScheduleBlock::factory()->ausencia($this->medico)->create(['fecha_inicio' => '2026-11-09', 'fecha_fin' => '2026-11-09']);
        $laterThisMonth = ScheduleBlock::factory()->ausencia($this->medico)->create(['fecha_inicio' => '2026-11-25', 'fecha_fin' => '2026-11-25']);
        ScheduleBlock::factory()->ausencia($this->medico)->create(['fecha_inicio' => '2026-12-03', 'fecha_fin' => '2026-12-03']);
        ScheduleBlock::factory()->create(['fecha_inicio' => '2026-11-09', 'fecha_fin' => '2026-11-09']);
        Sanctum::actingAs($this->secretaria);

        expect(blockIds('tipo=ausencia_medico&periodo=hoy'))->toBe([$today->id])
            ->and(blockIds('tipo=ausencia_medico&periodo=semana'))->toBe([$today->id, $tomorrow->id])
            ->and(blockIds('tipo=ausencia_medico&periodo=mes'))->toBe([$today->id, $tomorrow->id, $laterThisMonth->id]);
    });
});

describe('closures panel', function () {
    it('returns only the current month by default and the requested period forwards', function () {
        $thisMonth = ScheduleBlock::factory()->create(['fecha_inicio' => '2026-11-20', 'fecha_fin' => '2026-11-20', 'motivo' => 'Feriado local']);
        $navidad = ScheduleBlock::factory()->create(['fecha_inicio' => '2026-12-25', 'fecha_fin' => '2026-12-25', 'motivo' => 'Navidad']);
        $marzo = ScheduleBlock::factory()->create(['fecha_inicio' => '2027-03-02', 'fecha_fin' => '2027-03-03', 'motivo' => 'Carnaval']);
        Sanctum::actingAs($this->medico);

        expect(blockIds('tipo=cierre_consultorio'))->toBe([$thisMonth->id])
            ->and(blockIds('tipo=cierre_consultorio&periodo=1m'))->toBe([$thisMonth->id])
            ->and(blockIds('tipo=cierre_consultorio&periodo=3m'))->toBe([$thisMonth->id, $navidad->id])
            ->and(blockIds('tipo=cierre_consultorio&periodo=6m'))->toBe([$thisMonth->id, $navidad->id, $marzo->id])
            ->and(blockIds('tipo=cierre_consultorio&search=navidad'))->toBe([$navidad->id])
            ->and(blockIds('tipo=cierre_consultorio&periodo=1m&search=navidad'))->toBe([]);
    });

    it('returns every closure with estado=todos: current and upcoming first, then the history', function () {
        $past = ScheduleBlock::factory()->create(['fecha_inicio' => '2026-10-12', 'fecha_fin' => '2026-10-12']);
        $older = ScheduleBlock::factory()->create(['fecha_inicio' => '2026-05-01', 'fecha_fin' => '2026-05-01']);
        $navidad = ScheduleBlock::factory()->create(['fecha_inicio' => '2026-12-25', 'fecha_fin' => '2026-12-25']);
        $marzo = ScheduleBlock::factory()->create(['fecha_inicio' => '2027-03-02', 'fecha_fin' => '2027-03-03']);
        Sanctum::actingAs($this->admin);

        expect(blockIds('tipo=cierre_consultorio'))->toBe([])
            ->and(blockIds('tipo=cierre_consultorio&estado=todos'))->toBe([$navidad->id, $marzo->id, $past->id, $older->id]);
    });

    it('paginates on the server', function () {
        ScheduleBlock::factory()->count(5)->sequence(fn ($s) => ['fecha_inicio' => '2026-11-1'.$s->index, 'fecha_fin' => '2026-11-1'.$s->index])->create();
        Sanctum::actingAs($this->admin);

        $this->getJson('/api/schedule/blocks?tipo=cierre_consultorio&per_page=2&page=3')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 5)
            ->assertJsonPath('meta.last_page', 3);
    });
});

describe('automatic period', function () {
    it('picks the first period with closures, or the first one when there are none', function () {
        Sanctum::actingAs($this->secretaria);
        $query = 'tipo=cierre_consultorio&periodo=auto&periodos[]=1m&periodos[]=3m&periodos[]=6m&periodos[]=1a';

        $this->getJson("/api/schedule/blocks?{$query}")->assertOk()->assertJsonPath('periodo', '1m')->assertJsonCount(0, 'data');

        $marzo = ScheduleBlock::factory()->create(['fecha_inicio' => '2027-03-02', 'fecha_fin' => '2027-03-03']);
        $this->getJson("/api/schedule/blocks?{$query}")->assertJsonPath('periodo', '6m')->assertJsonPath('data.0.id', $marzo->id);

        $navidad = ScheduleBlock::factory()->create(['fecha_inicio' => '2026-12-25', 'fecha_fin' => '2026-12-25']);
        $this->getJson("/api/schedule/blocks?{$query}")->assertJsonPath('periodo', '3m')->assertJsonPath('data.*.id', [$navidad->id]);
    });

    it('moves the secretary absences from day to week to month', function () {
        Sanctum::actingAs($this->secretaria);
        $query = 'tipo=ausencia_medico&periodo=auto&periodos=hoy,semana,mes';

        $this->getJson("/api/schedule/blocks?{$query}")->assertJsonPath('periodo', 'hoy');

        ScheduleBlock::factory()->ausencia($this->medico)->create(['fecha_inicio' => '2026-11-10', 'fecha_fin' => '2026-11-10']);
        $this->getJson("/api/schedule/blocks?{$query}")->assertJsonPath('periodo', 'semana')->assertJsonCount(1, 'data');
    });

    it('requires the candidate periods', function () {
        Sanctum::actingAs($this->secretaria);

        $this->getJson('/api/schedule/blocks?periodo=auto')->assertUnprocessable()->assertJsonValidationErrors('periodos');
    });
});

describe('physician panels', function () {
    it('lists only their own current absences, and their history backwards by period', function () {
        $otro = User::factory()->medico()->create();
        $upcoming = ScheduleBlock::factory()->ausencia($this->medico)->create(['fecha_inicio' => '2026-11-12', 'fecha_fin' => '2026-11-12']);
        $ongoing = ScheduleBlock::factory()->ausencia($this->medico)->parcial('08:00', '12:00')->create(['fecha_inicio' => '2026-11-08', 'fecha_fin' => '2026-11-08']);
        $lastWeek = ScheduleBlock::factory()->ausencia($this->medico)->create(['fecha_inicio' => '2026-11-01', 'fecha_fin' => '2026-11-02', 'motivo' => 'Viaje']);
        $twoMonthsAgo = ScheduleBlock::factory()->ausencia($this->medico)->create(['fecha_inicio' => '2026-09-10', 'fecha_fin' => '2026-09-10', 'motivo' => 'Congreso']);
        ScheduleBlock::factory()->ausencia($otro)->create(['fecha_inicio' => '2026-11-13', 'fecha_fin' => '2026-11-13']);
        Sanctum::actingAs($this->medico);

        expect(blockIds('tipo=ausencia_medico&mias=1&estado=vigente'))->toBe([$ongoing->id, $upcoming->id])
            ->and(blockIds('tipo=ausencia_medico&mias=1&estado=pasado&periodo=1m&hacia=atras'))->toBe([$lastWeek->id])
            ->and(blockIds('tipo=ausencia_medico&mias=1&estado=pasado&periodo=3m&hacia=atras'))->toBe([$lastWeek->id, $twoMonthsAgo->id])
            ->and(blockIds('tipo=ausencia_medico&mias=1&estado=pasado&search=congreso'))->toBe([$twoMonthsAgo->id]);
    });
});

it('lets the admin search all physician absences only when asked', function () {
    $past = ScheduleBlock::factory()->ausencia($this->medico)->create(['fecha_inicio' => '2026-10-01', 'fecha_fin' => '2026-10-01', 'motivo' => 'Compras']);
    $future = ScheduleBlock::factory()->ausencia($this->medico)->create(['fecha_inicio' => '2026-11-30', 'fecha_fin' => '2026-11-30', 'motivo' => 'Compras']);
    Sanctum::actingAs($this->admin);

    expect(blockIds('tipo=ausencia_medico&search=compras'))->toBe([$past->id, $future->id])
        ->and(blockIds('tipo=ausencia_medico&from=2026-11-01&to=2026-11-30'))->toBe([$future->id]);
});
