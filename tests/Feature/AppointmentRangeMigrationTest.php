<?php

use Illuminate\Support\Facades\DB;

it('turns old appointments into 30 minute ranges without a consultation type', function () {
    $migration = require database_path('migrations/2026_11_08_000002_add_range_and_type_to_appointments_table.php');
    $migration->down();

    $patient = DB::table('patients')->insertGetId([
        'numero_historia' => 'HC-TEST', 'cedula' => '1710034065', 'nombres' => 'Ana', 'apellidos' => 'Pérez',
        'fecha_nacimiento' => '1990-01-01', 'created_at' => now(), 'updated_at' => now(),
    ]);
    $user = DB::table('users')->insertGetId([
        'nombre' => 'Secretaria', 'email' => 'old@test.test', 'password' => 'x', 'rol' => 'secretaria', 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('appointments')->insert([
        ['patient_id' => $patient, 'registrado_por' => $user, 'fecha' => '2026-11-03', 'hora' => '09:00', 'estado' => 'programada'],
        ['patient_id' => $patient, 'registrado_por' => $user, 'fecha' => '2026-11-03', 'hora' => '12:30', 'estado' => 'atendida'],
    ]);

    $migration->up();

    expect(DB::table('appointments')->orderBy('hora_inicio')->get(['hora_inicio', 'hora_fin', 'consultation_type_id'])->map(fn ($row) => (array) $row)->all())
        ->toBe([
            ['hora_inicio' => '09:00:00', 'hora_fin' => '09:30:00', 'consultation_type_id' => null],
            ['hora_inicio' => '12:30:00', 'hora_fin' => '13:00:00', 'consultation_type_id' => null],
        ]);
});
