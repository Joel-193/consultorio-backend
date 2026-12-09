<?php

use App\Models\Appointment;
use App\Models\ScheduleBlock;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-11-01 09:00');
    $this->medico = User::factory()->medico()->create();
    Sanctum::actingAs(User::factory()->secretaria()->create());
});

/**
 * Count the queries that read the appointments table while listing the blocks.
 */
function appointmentQueriesFor(int $blocks, object $test): int
{
    for ($day = 0; $day < $blocks; $day++) {
        $fecha = now()->addDays($day + 1)->toDateString();
        ScheduleBlock::factory()->ausencia($test->medico)->parcial('15:00', '19:00')->create(['fecha_inicio' => $fecha, 'fecha_fin' => $fecha]);
        Appointment::factory()->create(['fecha' => $fecha, 'hora_inicio' => '16:00']);
    }

    $queries = 0;
    DB::listen(function ($query) use (&$queries): void {
        if (str_contains($query->sql, '"appointments"')) {
            $queries++;
        }
    });

    $test->getJson('/api/schedule/blocks?periodo=6m&per_page=100')->assertOk();

    return $queries;
}

it('reads the appointments of the page in one query, whatever the number of blocks', function () {
    $few = appointmentQueriesFor(2, $this);

    ScheduleBlock::query()->delete();
    Appointment::query()->delete();

    $many = appointmentQueriesFor(8, $this);

    expect($many)->toBe($few)->and($many)->toBe(1);
});
