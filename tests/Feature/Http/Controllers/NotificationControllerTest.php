<?php

use App\Models\Appointment;
use App\Models\BusinessHour;
use App\Models\Notification;
use App\Models\Patient;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-11-02 08:00'); // Monday

    $this->admin = User::factory()->admin()->create();
    $this->medico = User::factory()->medico()->create();
    $this->secretaria = User::factory()->secretaria()->create();
    $this->shift = BusinessHour::factory()->create(['dia_semana' => 1, 'hora_inicio' => '09:00', 'hora_fin' => '13:00']);

    $this->patient = Patient::factory()->create(['nombres' => 'Ana', 'apellidos' => 'Pérez']);
    $this->cita = Appointment::factory()->for($this->patient)->create([
        'registrado_por' => $this->secretaria->id,
        'fecha' => '2026-11-09',
        'hora_inicio' => '10:00',
    ]);
});

function unreadCount(User $user): int
{
    Sanctum::actingAs($user);

    return test()->getJson('/api/notifications/unread-count')->assertOk()->json('data.no_leidas');
}

it('returns 401 when no token is provided', function () {
    $this->getJson('/api/notifications')->assertUnauthorized();
    $this->getJson('/api/notifications/unread-count')->assertUnauthorized();
});

describe('who is notified', function () {
    it('notifies the physician and the secretary, not the admin, when the admin leaves appointments out of hours', function () {
        Sanctum::actingAs($this->admin);
        $this->putJson("/api/schedule/hours/{$this->shift->id}", ['dia_semana' => 1, 'hora_inicio' => '11:00', 'hora_fin' => '13:00'])
            ->assertOk()
            ->assertJsonCount(1, 'citas_afectadas');

        expect(unreadCount($this->medico))->toBe(1)
            ->and(unreadCount($this->secretaria))->toBe(1)
            ->and(unreadCount($this->admin))->toBe(0);

        Sanctum::actingAs($this->secretaria);
        $this->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonPath('data.0.tipo', 'turno_editado')
            ->assertJsonPath('data.0.titulo', 'Turno actualizado')
            ->assertJsonPath('data.0.mensaje', 'Cambió el turno del lunes de 09:00 a 13:00 al lunes de 11:00 a 13:00. 1 cita quedó por reprogramar.')
            ->assertJsonPath('data.0.creado_por.nombre', $this->admin->nombre)
            ->assertJsonPath('data.0.creado_por.rol', 'admin')
            ->assertJsonPath('data.0.fecha', '2026-11-09')
            ->assertJsonPath('data.0.citas', [['id' => $this->cita->id, 'fecha' => '2026-11-09', 'hora' => '10:00', 'hora_fin' => '10:30', 'paciente' => 'Ana Pérez']])
            ->assertJsonPath('data.0.leida', false);
    });

    it('notifies the physician and the secretary when the admin closes the clinic, and hides the patient from the admin', function () {
        Sanctum::actingAs($this->admin);
        $this->postJson('/api/schedule/blocks', ['fecha_inicio' => '2026-11-09', 'fecha_fin' => '2026-11-09', 'motivo' => 'Feriado'])
            ->assertCreated();

        expect(unreadCount($this->admin))->toBe(0)
            ->and(unreadCount($this->medico))->toBe(1);

        Sanctum::actingAs($this->secretaria);
        $this->getJson('/api/notifications')
            ->assertJsonPath('data.0.tipo', 'bloqueo_creado')
            ->assertJsonPath('data.0.mensaje', 'Registró como no laborable el 09/11/2026 (Feriado). 1 cita quedó por reprogramar.')
            ->assertJsonPath('data.0.citas.0.paciente', 'Ana Pérez');

        Sanctum::actingAs($this->medico);
        $this->deleteJson("/api/schedule/hours/{$this->shift->id}")->assertOk();

        Sanctum::actingAs($this->admin);
        $response = $this->getJson('/api/notifications')->assertOk();
        expect($response->json('data.0.citas'))->toBe([['id' => $this->cita->id, 'fecha' => '2026-11-09', 'hora' => '10:00', 'hora_fin' => '10:30']])
            ->and($response->getContent())->not->toContain('Pérez');
    });

    it('notifies when a shift is deleted or a block is edited over appointments', function () {
        Sanctum::actingAs($this->admin);
        $block = $this->postJson('/api/schedule/blocks', ['fecha_inicio' => '2026-11-10', 'fecha_fin' => '2026-11-10', 'motivo' => 'Feriado'])->json('data.id');
        $this->putJson("/api/schedule/blocks/{$block}", ['fecha_inicio' => '2026-11-09', 'fecha_fin' => '2026-11-10', 'motivo' => 'Feriado'])->assertOk();
        $this->deleteJson("/api/schedule/hours/{$this->shift->id}")->assertOk();

        Sanctum::actingAs($this->secretaria);
        $this->getJson('/api/notifications')
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.tipo', 'turno_eliminado')
            ->assertJsonPath('data.0.mensaje', 'Eliminó el turno del lunes de 09:00 a 13:00. 1 cita quedó por reprogramar.')
            ->assertJsonPath('data.1.tipo', 'bloqueo_editado')
            ->assertJsonPath('data.1.mensaje', 'Cambió el día no laborable a del 09/11/2026 al 10/11/2026 (Feriado). 1 cita quedó por reprogramar.');
    });

    it('does not notify when no appointment is affected', function () {
        Sanctum::actingAs($this->admin);
        $this->putJson("/api/schedule/hours/{$this->shift->id}", ['dia_semana' => 1, 'hora_inicio' => '08:00', 'hora_fin' => '13:00'])->assertOk();
        $this->postJson('/api/schedule/hours', ['dia_semana' => 2, 'hora_inicio' => '09:00', 'hora_fin' => '13:00'])->assertCreated();
        $this->postJson('/api/schedule/blocks', ['fecha_inicio' => '2026-11-11', 'fecha_fin' => '2026-11-11', 'motivo' => 'Feriado'])->assertCreated();

        expect(Notification::count())->toBe(0);
    });

    it('does not let the secretary change the schedule, so she never generates notifications', function () {
        Sanctum::actingAs($this->secretaria);
        $this->putJson("/api/schedule/hours/{$this->shift->id}", ['dia_semana' => 1, 'hora_inicio' => '11:00', 'hora_fin' => '13:00'])->assertForbidden();
        $this->postJson('/api/schedule/blocks', ['fecha_inicio' => '2026-11-09', 'fecha_fin' => '2026-11-09', 'motivo' => 'X'])->assertForbidden();

        expect(Notification::count())->toBe(0);
    });

    it('skips inactive users and other users with the author role', function () {
        $otroAdmin = User::factory()->admin()->create();
        $inactiva = User::factory()->secretaria()->inactivo()->create();

        Sanctum::actingAs($this->admin);
        $this->deleteJson("/api/schedule/hours/{$this->shift->id}")->assertOk();

        expect(Notification::sole()->recipients()->pluck('user_id')->sort()->values()->all())
            ->toBe([$this->medico->id, $this->secretaria->id])
            ->and($otroAdmin->id)->not->toBe($inactiva->id);
    });
});

describe('read state', function () {
    beforeEach(function () {
        Appointment::factory()->create(['registrado_por' => $this->secretaria->id, 'fecha' => '2026-11-09', 'hora_inicio' => '12:00']);
        Sanctum::actingAs($this->admin);
        $this->putJson("/api/schedule/hours/{$this->shift->id}", ['dia_semana' => 1, 'hora_inicio' => '11:00', 'hora_fin' => '13:00']);
        $this->deleteJson("/api/schedule/hours/{$this->shift->id}");
        $this->ids = Notification::orderBy('id')->pluck('id');
    });

    it('marks one notification as read only for the current user', function () {
        Sanctum::actingAs($this->secretaria);
        $this->patchJson("/api/notifications/{$this->ids[0]}/read")->assertNoContent();

        expect(unreadCount($this->secretaria))->toBe(1)
            ->and(unreadCount($this->medico))->toBe(2);

        Sanctum::actingAs($this->secretaria);
        $this->getJson('/api/notifications?no_leidas=1')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->ids[1]);
        $this->getJson('/api/notifications')
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.1.leida', true);
    });

    it('marks every notification as read', function () {
        Sanctum::actingAs($this->medico);
        $this->postJson('/api/notifications/read-all')->assertOk()->assertJsonPath('data.actualizadas', 2);

        expect(unreadCount($this->medico))->toBe(0)
            ->and(unreadCount($this->secretaria))->toBe(2);
    });

    it('keeps the first read date when reading again', function () {
        Sanctum::actingAs($this->medico);
        $this->patchJson("/api/notifications/{$this->ids[0]}/read");
        $this->travel(1)->hours();
        $this->patchJson("/api/notifications/{$this->ids[0]}/read")->assertNoContent();

        expect($this->getJson('/api/notifications')->json('data.1.leida_en'))->toStartWith('2026-11-02T13:00'); // 08:00 in Guayaquil, serialized in UTC like every date
    });

    it('answers 404 for a notification of another user and does not list it', function () {
        Sanctum::actingAs($this->admin);
        $this->patchJson("/api/notifications/{$this->ids[0]}/read")
            ->assertNotFound()
            ->assertJsonPath('message', 'La notificación no existe.');
        $this->getJson('/api/notifications')->assertJsonCount(0, 'data');

        expect(unreadCount($this->medico))->toBe(2);
    });

    it('validates the filters', function () {
        Sanctum::actingAs($this->medico);
        $this->getJson('/api/notifications?no_leidas=quizas&per_page=500')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['no_leidas', 'per_page']);
    });
});
