<?php

use App\Models\Appointment;
use App\Models\Notification;
use App\Models\Patient;
use App\Models\ScheduleBlock;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-11-02 10:07'); // Monday
    seedBusinessHours();
    $this->admin = User::factory()->admin()->create();
    $this->medico = User::factory()->medico()->create();
    $this->secretaria = User::factory()->secretaria()->create();
});

describe('who creates what', function () {
    it('makes the admin create clinic closures and the physician create absences', function () {
        Sanctum::actingAs($this->admin);
        $this->postJson('/api/schedule/blocks', ['fecha_inicio' => '2026-12-25', 'fecha_fin' => '2026-12-26', 'motivo' => 'Navidad'])
            ->assertCreated()
            ->assertJsonPath('data.tipo', 'cierre_consultorio')
            ->assertJsonPath('data.estado', 'proximo');

        Sanctum::actingAs($this->medico);
        $this->postJson('/api/schedule/blocks', ['fecha_inicio' => '2026-11-04', 'fecha_fin' => '2026-11-04', 'hora_inicio' => '10:00', 'hora_fin' => '11:00', 'motivo' => 'Compras'])
            ->assertCreated()
            ->assertJsonPath('data.tipo', 'ausencia_medico')
            ->assertJsonPath('data.registrado_por.id', $this->medico->id);
    });

    it('rejects a type that does not belong to the role', function () {
        Sanctum::actingAs($this->admin);
        $this->postJson('/api/schedule/blocks', ['tipo' => 'ausencia_medico', 'fecha_inicio' => '2026-12-25', 'fecha_fin' => '2026-12-25', 'motivo' => 'X'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['tipo' => 'El administrador solo registra cierres del consultorio.']);

        Sanctum::actingAs($this->medico);
        $this->postJson('/api/schedule/blocks', ['tipo' => 'cierre_consultorio', 'fecha_inicio' => '2026-12-25', 'fecha_fin' => '2026-12-25', 'motivo' => 'X'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['tipo' => 'El médico solo registra ausencias.']);
    });

    it('does not let the secretary create anything', function () {
        Sanctum::actingAs($this->secretaria);

        $this->postJson('/api/schedule/blocks', ['fecha_inicio' => '2026-12-25', 'fecha_fin' => '2026-12-25', 'motivo' => 'X'])->assertForbidden();
        $this->assertDatabaseCount('schedule_blocks', 0);
    });

    it('does not accept hours in a clinic closure', function () {
        Sanctum::actingAs($this->admin);

        $this->postJson('/api/schedule/blocks', ['fecha_inicio' => '2026-12-24', 'fecha_fin' => '2026-12-24', 'hora_inicio' => '15:00', 'hora_fin' => '19:00', 'motivo' => 'Nochebuena'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'hora_inicio' => 'Los cierres del consultorio son siempre por días completos.',
                'hora_fin' => 'Los cierres del consultorio son siempre por días completos.',
            ]);
    });

    it('does not let the admin edit, delete or end the physician absences', function () {
        $absence = ScheduleBlock::factory()->ausencia($this->medico)->create(['fecha_inicio' => '2026-11-10', 'fecha_fin' => '2026-11-10']);
        Sanctum::actingAs($this->admin);

        $this->putJson("/api/schedule/blocks/{$absence->id}", ['fecha_inicio' => '2026-11-11', 'fecha_fin' => '2026-11-11', 'motivo' => 'X'])->assertForbidden();
        $this->deleteJson("/api/schedule/blocks/{$absence->id}")->assertForbidden();
        $this->postJson("/api/schedule/blocks/{$absence->id}/end-now")->assertForbidden();
        $this->assertModelExists($absence);
    });

    it('does not let the physician change the clinic closures', function () {
        $closure = ScheduleBlock::factory()->create(['fecha_inicio' => '2026-11-10', 'fecha_fin' => '2026-11-10']);
        Sanctum::actingAs($this->medico);

        $this->deleteJson("/api/schedule/blocks/{$closure->id}")->assertForbidden();
    });
});

describe('time rules', function () {
    it('deletes an upcoming block', function () {
        $absence = ScheduleBlock::factory()->ausencia($this->medico)->parcial('11:00', '12:00')->create(['fecha_inicio' => '2026-11-02', 'fecha_fin' => '2026-11-02']);
        Sanctum::actingAs($this->medico);

        $this->deleteJson("/api/schedule/blocks/{$absence->id}")->assertNoContent();
        $this->assertModelMissing($absence);
    });

    it('does not delete a block in progress', function () {
        $absence = ScheduleBlock::factory()->ausencia($this->medico)->parcial('10:00', '12:00')->create(['fecha_inicio' => '2026-11-02', 'fecha_fin' => '2026-11-02']);
        Sanctum::actingAs($this->medico);

        $this->deleteJson("/api/schedule/blocks/{$absence->id}")
            ->assertConflict()
            ->assertJsonPath('message', 'Este bloqueo ya empezó y no se puede eliminar. Use «Terminar ahora» para acortarlo.');
        $this->assertModelExists($absence);
    });

    it('keeps a past block as history', function () {
        $closure = ScheduleBlock::factory()->create(['fecha_inicio' => '2026-10-20', 'fecha_fin' => '2026-10-21']);
        Sanctum::actingAs($this->admin);

        $this->deleteJson("/api/schedule/blocks/{$closure->id}")
            ->assertConflict()
            ->assertJsonPath('message', 'Este bloqueo ya terminó y se conserva como historial.');
        $this->putJson("/api/schedule/blocks/{$closure->id}", ['fecha_inicio' => '2026-10-20', 'fecha_fin' => '2026-10-22', 'motivo' => 'X'])
            ->assertConflict();
        $this->assertModelExists($closure);
    });

    it('does not let a block in progress change its start', function () {
        $closure = ScheduleBlock::factory()->create(['fecha_inicio' => '2026-11-01', 'fecha_fin' => '2026-11-05', 'motivo' => 'Vacaciones']);
        Sanctum::actingAs($this->admin);

        $this->putJson("/api/schedule/blocks/{$closure->id}", ['fecha_inicio' => '2026-11-03', 'fecha_fin' => '2026-11-05', 'motivo' => 'Vacaciones'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['fecha_inicio' => 'Este bloqueo ya empezó: no se puede cambiar su inicio. Use «Terminar ahora» para acortarlo.']);

        $this->putJson("/api/schedule/blocks/{$closure->id}", ['fecha_inicio' => '2026-11-01', 'fecha_fin' => '2026-11-07', 'motivo' => 'Vacaciones largas'])
            ->assertOk()
            ->assertJsonPath('data.fecha_fin', '2026-11-07');
    });
});

describe('end now', function () {
    it('ends an absence by hours at the current time rounded to 15 minutes and tells the secretary', function () {
        $absence = ScheduleBlock::factory()->ausencia($this->medico)->parcial('09:00', '12:00')->create(['fecha_inicio' => '2026-11-02', 'fecha_fin' => '2026-11-02', 'motivo' => 'Compras']);
        Sanctum::actingAs($this->medico);

        $this->postJson("/api/schedule/blocks/{$absence->id}/end-now")
            ->assertOk()
            ->assertJsonPath('data.hora_fin', '10:15')
            ->assertJsonPath('data.estado', 'en_curso');

        $notification = Notification::sole();
        expect($notification->tipo->value)->toBe('ausencia_terminada')
            ->and($notification->mensaje)->toBe('El doctor terminó antes su ausencia (Compras): ahora termina el 02/11/2026 a las 10:15. Las horas siguientes vuelven a estar libres en la agenda.')
            ->and($notification->recipients()->pluck('user_id')->all())->toBe([$this->secretaria->id]);
    });

    it('ends a multi-day absence that started earlier on the previous day', function () {
        $absence = ScheduleBlock::factory()->ausencia($this->medico)->create(['fecha_inicio' => '2026-10-30', 'fecha_fin' => '2026-11-06']);
        Sanctum::actingAs($this->medico);

        $this->postJson("/api/schedule/blocks/{$absence->id}/end-now")->assertOk()->assertJsonPath('data.fecha_fin', '2026-11-01');
    });

    it('turns a whole day that started today into hours ending now', function () {
        $closure = ScheduleBlock::factory()->create(['fecha_inicio' => '2026-11-02', 'fecha_fin' => '2026-11-04']);
        Sanctum::actingAs($this->admin);

        $this->postJson("/api/schedule/blocks/{$closure->id}/end-now")
            ->assertOk()
            ->assertJsonPath('data.fecha_fin', '2026-11-02')
            ->assertJsonPath('data.hora_inicio', '00:00')
            ->assertJsonPath('data.hora_fin', '10:15');

        expect(Notification::count())->toBe(0);
    });

    it('only ends blocks in progress', function () {
        $absence = ScheduleBlock::factory()->ausencia($this->medico)->create(['fecha_inicio' => '2026-11-10', 'fecha_fin' => '2026-11-10']);
        Sanctum::actingAs($this->medico);

        $this->postJson("/api/schedule/blocks/{$absence->id}/end-now")
            ->assertConflict()
            ->assertJsonPath('message', 'Solo se puede terminar ahora un bloqueo en curso.');
    });
});

describe('absence notifications and affected appointments', function () {
    it('tells the secretary about a new absence with its date, hours, reason and affected appointments', function () {
        $patient = Patient::factory()->create(['nombres' => 'Ana', 'apellidos' => 'Pérez']);
        $cita = Appointment::factory()->for($patient)->create(['fecha' => '2026-11-04', 'hora_inicio' => '10:00']);
        Sanctum::actingAs($this->medico);

        $this->postJson('/api/schedule/blocks', ['fecha_inicio' => '2026-11-04', 'fecha_fin' => '2026-11-04', 'hora_inicio' => '10:00', 'hora_fin' => '11:00', 'motivo' => 'Compras'])
            ->assertCreated()
            ->assertJsonCount(1, 'citas_afectadas');

        Sanctum::actingAs($this->secretaria);
        $this->getJson('/api/notifications')
            ->assertJsonPath('data.0.tipo', 'ausencia_creada')
            ->assertJsonPath('data.0.mensaje', 'El doctor estará ausente el 04/11/2026 de 10:00 a 11:00 (Compras). 1 cita quedó por reprogramar.')
            ->assertJsonPath('data.0.citas.0.id', $cita->id);

        $recipients = User::whereIn('id', Notification::sole()->recipients()->pluck('user_id'))->get();
        expect($recipients->pluck('id'))->toContain($this->secretaria->id)
            ->and($recipients->pluck('rol')->unique()->map->value->all())->toBe(['secretaria']);
    });

    it('also tells the secretary when the absence leaves no appointments, but not when it is edited', function () {
        Sanctum::actingAs($this->medico);
        $id = $this->postJson('/api/schedule/blocks', ['fecha_inicio' => '2026-11-05', 'fecha_fin' => '2026-11-05', 'motivo' => 'Congreso'])->json('data.id');
        $this->putJson("/api/schedule/blocks/{$id}", ['fecha_inicio' => '2026-11-05', 'fecha_fin' => '2026-11-06', 'motivo' => 'Congreso'])->assertOk();

        expect(Notification::sole()->mensaje)->toBe('El doctor estará ausente el 05/11/2026 (Congreso). No hay citas por reprogramar.');
    });

    it('counts the appointments left to reschedule in each block for the physician and the secretary only', function () {
        $absence = ScheduleBlock::factory()->ausencia($this->medico)->parcial('15:00', '19:00')->create(['fecha_inicio' => '2026-11-04', 'fecha_fin' => '2026-11-04']);
        Appointment::factory()->create(['fecha' => '2026-11-04', 'hora_inicio' => '16:00']);
        Appointment::factory()->create(['fecha' => '2026-11-04', 'hora_inicio' => '10:00']);

        Sanctum::actingAs($this->secretaria);
        $this->getJson('/api/schedule/blocks')->assertJsonPath('data.0.citas_por_reprogramar', 1);

        Sanctum::actingAs($this->admin);
        expect($this->getJson('/api/schedule/blocks')->json('data.0'))->not->toHaveKey('citas_por_reprogramar')
            ->and($absence->id)->toBeInt();
    });
});

it('warns how many appointments a block would cover before saving it', function () {
    Appointment::factory()->create(['fecha' => '2026-11-04', 'hora_inicio' => '10:00']);
    Appointment::factory()->create(['fecha' => '2026-11-04', 'hora_inicio' => '16:00']);
    Appointment::factory()->cancelada()->create(['fecha' => '2026-11-04', 'hora_inicio' => '10:30']);

    Sanctum::actingAs($this->medico);
    $this->getJson('/api/schedule/blocks/preview?fecha_inicio=2026-11-04&fecha_fin=2026-11-04&hora_inicio=09:00&hora_fin=11:00')
        ->assertOk()
        ->assertExactJson(['citas_afectadas' => 1]);

    Sanctum::actingAs($this->admin);
    $this->getJson('/api/schedule/blocks/preview?fecha_inicio=2026-11-04&fecha_fin=2026-11-04')->assertExactJson(['citas_afectadas' => 2]);

    Sanctum::actingAs($this->secretaria);
    $this->getJson('/api/schedule/blocks/preview?fecha_inicio=2026-11-04&fecha_fin=2026-11-04')->assertForbidden();
});

describe('index filters', function () {
    it('filters by type, status and reason, with past blocks only when asked', function () {
        $past = ScheduleBlock::factory()->ausencia($this->medico)->create(['fecha_inicio' => '2026-10-20', 'fecha_fin' => '2026-10-20', 'motivo' => 'Compras de insumos']);
        $current = ScheduleBlock::factory()->ausencia($this->medico)->parcial('10:00', '11:00')->create(['fecha_inicio' => '2026-11-02', 'fecha_fin' => '2026-11-02', 'motivo' => 'Reunión']);
        $upcoming = ScheduleBlock::factory()->ausencia($this->medico)->create(['fecha_inicio' => '2026-11-20', 'fecha_fin' => '2026-11-20', 'motivo' => 'Compras']);
        ScheduleBlock::factory()->create(['fecha_inicio' => '2026-12-25', 'fecha_fin' => '2026-12-25']);
        Sanctum::actingAs($this->admin);

        $ids = fn (string $query) => $this->getJson("/api/schedule/blocks?{$query}")->assertOk()->json('data.*.id');

        expect($ids('tipo=ausencia_medico'))->toBe([$current->id, $upcoming->id])
            ->and($ids('tipo=ausencia_medico&estado=pasado'))->toBe([$past->id])
            ->and($ids('tipo=ausencia_medico&estado=en_curso'))->toBe([$current->id])
            ->and($ids('tipo=ausencia_medico&estado=proximo'))->toBe([$upcoming->id])
            ->and($ids('tipo=ausencia_medico&estado=pasado&search=compras'))->toBe([$past->id])
            ->and($ids('tipo=ausencia_medico&from=2026-10-01&search=compras'))->toBe([$past->id, $upcoming->id]);
    });
});

it('turns every existing block into a clinic closure when migrating', function () {
    $migration = require database_path('migrations/2026_11_08_000003_add_tipo_to_schedule_blocks_table.php');
    $migration->down();
    DB::table('schedule_blocks')->insert(['fecha_inicio' => '2026-12-25', 'fecha_fin' => '2026-12-25', 'motivo' => 'Navidad', 'registrado_por' => $this->medico->id]);

    $migration->up();

    expect(DB::table('schedule_blocks')->pluck('tipo')->all())->toBe(['cierre_consultorio']);
});
