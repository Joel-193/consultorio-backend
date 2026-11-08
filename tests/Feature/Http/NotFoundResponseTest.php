<?php

use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Sanctum::actingAs(User::factory()->secretaria()->create());
});

it('answers a missing model in spanish without exposing the class name', function () {
    $this->getJson('/api/patients/999999')
        ->assertNotFound()
        ->assertExactJson(['message' => 'El recurso solicitado no existe.']);
});

it('answers an unknown api route in spanish', function () {
    $this->getJson('/api/ruta-que-no-existe')
        ->assertNotFound()
        ->assertExactJson(['message' => 'El recurso solicitado no existe.']);
});

it('keeps the custom message of an explicit 404', function () {
    $this->patchJson('/api/notifications/999999/read')
        ->assertNotFound()
        ->assertExactJson(['message' => 'La notificación no existe.']);
});
