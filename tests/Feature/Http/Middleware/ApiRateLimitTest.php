<?php

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    RateLimiter::clear('api');
});

it('answers 429 after 120 requests per minute from the same user', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    for ($i = 0; $i < 120; $i++) {
        $this->getJson('/api/me')->assertOk();
    }

    $this->getJson('/api/me')->assertStatus(429);
});

it('counts the limit per user, so another user is not blocked', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    for ($i = 0; $i < 120; $i++) {
        $this->getJson('/api/me');
    }

    Sanctum::actingAs(User::factory()->medico()->create());
    $this->getJson('/api/me')->assertOk();
});
