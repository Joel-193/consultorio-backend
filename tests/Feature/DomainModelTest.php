<?php

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\BusinessHour;
use App\Models\Consultation;
use App\Models\MedicalHistory;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Pregnancy;
use App\Models\PrenatalControl;
use App\Models\ScheduleBlock;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

test('every factory persists a valid record', function (string $model) {
    $record = $model::factory()->create();

    expect($record->exists)->toBeTrue();
})->with([
    User::class,
    Patient::class,
    MedicalHistory::class,
    Appointment::class,
    Consultation::class,
    Pregnancy::class,
    PrenatalControl::class,
    Payment::class,
    AuditLog::class,
    BusinessHour::class,
    ScheduleBlock::class,
]);

test('a user has a single role cast to the enum', function () {
    $medico = User::factory()->medico()->create();

    expect($medico->rol)->toBe(UserRole::Medico)
        ->and($medico->hasRole(UserRole::Medico, UserRole::Admin))->toBeTrue()
        ->and($medico->hasRole(UserRole::Secretaria))->toBeFalse();
});

test('a pregnancy calculates its due date 280 days after the last menstrual period', function () {
    $pregnancy = Pregnancy::factory()->create(['fum' => '2026-01-01']);

    expect($pregnancy->fpp->toDateString())->toBe('2026-10-08');

    $pregnancy->update(['fum' => '2026-02-01']);

    expect($pregnancy->fresh()->fpp->toDateString())->toBe('2026-11-08');
});

test('a prenatal control calculates the gestational age in completed weeks', function () {
    $pregnancy = Pregnancy::factory()->create(['fum' => '2026-01-01']);

    $control = PrenatalControl::factory()->for($pregnancy)->create(['fecha' => '2026-03-20']);

    expect($control->semanas_gestacion)->toBe(11);
});

test('the factory leaves the fundal height empty before week 12 and close to the weeks afterwards', function () {
    $pregnancy = Pregnancy::factory()->create(['fum' => '2026-01-01']);

    $early = PrenatalControl::factory()->for($pregnancy)->create(['fecha' => '2026-03-20']);
    $late = PrenatalControl::factory()->for($pregnancy)->create(['fecha' => '2026-07-01']);

    expect($early->altura_uterina)->toBeNull()
        ->and((float) $late->altura_uterina)->toBeGreaterThanOrEqual($late->semanas_gestacion - 2)
        ->toBeLessThanOrEqual($late->semanas_gestacion + 2);
});

test('deleting a patient keeps the record and its clinical data', function () {
    $patient = Patient::factory()->create();
    $consultation = Consultation::factory()->for($patient)->create();

    $patient->delete();

    expect($patient->trashed())->toBeTrue()
        ->and(Patient::withTrashed()->find($patient->id))->not->toBeNull()
        ->and(Consultation::find($consultation->id))->not->toBeNull();
});

test('the database refuses to hard delete a patient with clinical records', function () {
    $patient = Patient::factory()->create();
    Consultation::factory()->for($patient)->create();

    $patient->forceDelete();
})->throws(QueryException::class);

test('the database rejects an appointment status outside the allowed values', function () {
    $appointment = Appointment::factory()->create();

    expect($appointment->estado)->toBe(AppointmentStatus::Programada);

    DB::table('appointments')->where('id', $appointment->id)->update(['estado' => 'inventado']);
})->throws(QueryException::class);

test('date attributes serialize without time or timezone', function () {
    $patient = Patient::factory()->create(['fecha_nacimiento' => '1990-05-17']);

    expect($patient->toArray()['fecha_nacimiento'])->toBe('1990-05-17');
});

test('the database refuses a marital status outside the allowed values', function () {
    $patient = Patient::factory()->create();

    DB::table('patients')->where('id', $patient->id)->update(['estado_civil' => 'inventado']);
})->throws(QueryException::class);

test('the database accepts a patient without marital status', function () {
    $patient = Patient::factory()->create(['estado_civil' => null]);

    expect(DB::table('patients')->where('id', $patient->id)->value('estado_civil'))->toBeNull();
});

test('the database refuses a payment of zero or less', function () {
    $payment = Payment::factory()->create();

    DB::table('payments')->where('id', $payment->id)->update(['monto' => 0]);
})->throws(QueryException::class);

test('the database refuses a negative service price', function () {
    $service = Service::factory()->create();

    DB::table('services')->where('id', $service->id)->update(['precio' => -1]);
})->throws(QueryException::class);

test('the foreign keys used in joins and filters have their own index', function () {
    $indexes = collect(DB::select('select indexname from pg_indexes where schemaname = current_schema()'))->pluck('indexname');

    expect($indexes)->toContain(
        'payments_consultation_id_index',
        'payments_service_id_index',
        'consultations_medico_id_index',
        'appointments_consultation_type_id_index',
        'appointments_registrado_por_index',
        'schedule_blocks_registrado_por_index',
        'notifications_creado_por_index',
        'cash_closings_cerrado_por_index',
        'notifications_embarazo_id_index',
    );
});
