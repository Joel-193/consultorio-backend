<?php

use App\Enums\UserRole;
use App\Models\BusinessHour;
use App\Models\Patient;
use App\Models\ScheduleBlock;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\Hash;

it('seeds only the administrator, the catalog and the hours in production', function () {
    config(['consultorio.admin.email' => 'admin@clinica.test', 'consultorio.admin.password' => 'clave-segura-2026']);
    $this->app->detectEnvironment(fn () => 'production');

    app(DatabaseSeeder::class)();

    expect(User::pluck('email')->all())->toBe(['admin@clinica.test'])
        ->and(User::sole()->rol)->toBe(UserRole::Admin)
        ->and(Hash::check('clave-segura-2026', User::sole()->password))->toBeTrue()
        ->and(Patient::count())->toBe(0)
        ->and(ScheduleBlock::count())->toBe(0)
        ->and(Service::count())->toBe(6)
        ->and(BusinessHour::count())->toBe(12)
        ->and(User::where('email', UserSeeder::SECRETARIA)->exists())->toBeFalse();
});

it('refuses to seed production without an administrator in the environment', function () {
    config(['consultorio.admin.email' => null, 'consultorio.admin.password' => null]);
    $this->app->detectEnvironment(fn () => 'production');

    app(DatabaseSeeder::class)();
})->throws(RuntimeException::class, 'ADMIN_EMAIL');
