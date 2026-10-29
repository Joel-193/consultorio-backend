<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MedicalHistoryController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/me', [AuthController::class, 'me'])->name('me');

    Route::apiResource('users', UserController::class);

    Route::apiResource('patients', PatientController::class);
    Route::get('/patients/{patient}/history', [MedicalHistoryController::class, 'show'])->name('patients.history.show');
    Route::put('/patients/{patient}/history', [MedicalHistoryController::class, 'update'])->name('patients.history.update');
});
