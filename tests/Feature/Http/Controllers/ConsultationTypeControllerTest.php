<?php

use App\Models\ConsultationType;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

it('returns 401 when no token is provided', function () {
    $this->getJson('/api/consultation-types')->assertUnauthorized();
});

it('loads the initial types with the migration', function () {
    expect(ConsultationType::orderBy('id')->pluck('duracion_minutos', 'nombre')->all())->toBe([
        'Revisión / control' => 30,
        'Consejería' => 30,
        'Primera consulta' => 45,
        'Procedimiento menor' => 60,
        'Cesárea' => null,
        'Parto natural' => null,
    ]);
});

it('lets every role read the catalog, optionally only the active types', function (string $rol) {
    ConsultationType::query()->delete();
    ConsultationType::factory()->create(['nombre' => 'Control']);
    ConsultationType::factory()->inactivo()->create(['nombre' => 'Antiguo']);
    Sanctum::actingAs(User::factory()->create(['rol' => $rol]));

    expect($this->getJson('/api/consultation-types')->assertOk()->json('data.*.nombre'))->toBe(['Antiguo', 'Control'])
        ->and($this->getJson('/api/consultation-types?activo=1')->assertOk()->json('data.*.nombre'))->toBe(['Control']);
})->with(['admin', 'secretaria', 'medico']);

it('lets the admin create, edit and deactivate a type', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $id = $this->postJson('/api/consultation-types', ['nombre' => ' Ecografía ', 'duracion_minutos' => 45])
        ->assertCreated()
        ->assertJsonPath('data.nombre', 'Ecografía')
        ->assertJsonPath('data.activo', true)
        ->json('data.id');

    $this->putJson("/api/consultation-types/{$id}", ['nombre' => 'Ecografía obstétrica', 'duracion_minutos' => null])
        ->assertOk()
        ->assertJsonPath('data.duracion_minutos', null);

    $this->putJson("/api/consultation-types/{$id}", ['activo' => false])
        ->assertOk()
        ->assertJsonPath('data.nombre', 'Ecografía obstétrica')
        ->assertJsonPath('data.activo', false);
});

it('forbids the secretary and the physician from changing the catalog', function (string $rol) {
    $type = ConsultationType::factory()->create();
    Sanctum::actingAs(User::factory()->create(['rol' => $rol]));

    $this->postJson('/api/consultation-types', ['nombre' => 'Nuevo'])->assertForbidden();
    $this->putJson("/api/consultation-types/{$type->id}", ['activo' => false])->assertForbidden();
    $this->deleteJson("/api/consultation-types/{$type->id}")->assertStatus(405);
})->with(['secretaria', 'medico']);

it('validates a unique name and a duration in steps of 15 minutes', function (array $data, string $campo, string $mensaje) {
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson('/api/consultation-types', $data)->assertUnprocessable()->assertJsonValidationErrors([$campo => $mensaje]);
})->with([
    'duplicated' => [['nombre' => 'Consejería'], 'nombre', 'Ya existe un tipo de consulta con ese nombre.'],
    'missing name' => [['duracion_minutos' => 30], 'nombre', 'El campo nombre es obligatorio.'],
    'not a multiple of 15' => [['nombre' => 'X', 'duracion_minutos' => 20], 'duracion_minutos', 'La duración debe ser múltiplo de 15 minutos.'],
    'zero' => [['nombre' => 'X', 'duracion_minutos' => 0], 'duracion_minutos', 'La duración debe ser de al menos 15 minutos.'],
]);

it('keeps its own name when editing', function () {
    $type = ConsultationType::where('nombre', 'Consejería')->first();
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->putJson("/api/consultation-types/{$type->id}", ['nombre' => 'Consejería', 'duracion_minutos' => 15])->assertOk();
});

it('rejects a duration that breaks the database check', function () {
    expect(fn () => DB::table('consultation_types')->insert(['nombre' => 'Z', 'duracion_minutos' => 20]))
        ->toThrow(QueryException::class);
});
