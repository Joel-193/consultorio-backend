<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AvailableSlotController;
use App\Http\Controllers\BusinessHourController;
use App\Http\Controllers\CashClosingController;
use App\Http\Controllers\ConsultationController;
use App\Http\Controllers\ConsultationTypeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MedicalHistoryController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PregnancyController;
use App\Http\Controllers\PrenatalControlController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ScheduleBlockController;
use App\Http\Controllers\ScheduleSettingsController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserPhotoController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login');

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/me', [AuthController::class, 'me'])->name('me');
    Route::put('/me', [AuthController::class, 'updateProfile'])->name('me.update');
    Route::put('/me/password', [AuthController::class, 'updatePassword'])->middleware('throttle:6,1')->name('me.password');

    Route::apiResource('users', UserController::class);
    Route::post('/users/{user}/photo', [UserPhotoController::class, 'update'])->name('users.photo.update');
    Route::delete('/users/{user}/photo', [UserPhotoController::class, 'destroy'])->name('users.photo.destroy');

    Route::get('/patients/check-cedula', [PatientController::class, 'checkCedula'])->middleware('throttle:check-cedula')->name('patients.check-cedula');
    Route::apiResource('patients', PatientController::class)->withTrashed(['show']);
    Route::post('/patients/{patient}/restore', [PatientController::class, 'restore'])->withTrashed()->name('patients.restore');
    Route::get('/patients/{patient}/history', [MedicalHistoryController::class, 'show'])->withTrashed()->name('patients.history.show');
    Route::put('/patients/{patient}/history', [MedicalHistoryController::class, 'update'])->name('patients.history.update');
    Route::get('/patients/{patient}/consultations', [ConsultationController::class, 'forPatient'])->withTrashed()->name('patients.consultations');

    Route::apiResource('consultations', ConsultationController::class)->except('destroy');

    Route::post('/pregnancies/{pregnancy}/close', [PregnancyController::class, 'close'])->name('pregnancies.close');
    Route::apiResource('pregnancies', PregnancyController::class)->except('destroy');
    Route::apiResource('pregnancies.controls', PrenatalControlController::class)->parameters(['controls' => 'prenatalControl'])->scoped(['prenatalControl' => 'id'])->except('destroy');

    Route::apiResource('consultation-types', ConsultationTypeController::class)->parameters(['consultation-types' => 'consultationType'])->except('destroy');

    Route::get('/appointments/to-reschedule', [AppointmentController::class, 'toReschedule'])->name('appointments.to-reschedule');
    Route::get('/appointments/agenda', [AppointmentController::class, 'agenda'])->name('appointments.agenda');
    Route::patch('/appointments/{appointment}/status', [AppointmentController::class, 'updateStatus'])->name('appointments.status');
    Route::apiResource('appointments', AppointmentController::class)->except('destroy');

    Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
    Route::post('/payments/{payment}/confirm', [PaymentController::class, 'confirm'])->name('payments.confirm');
    Route::post('/payments/{payment}/void', [PaymentController::class, 'void'])->name('payments.void');
    Route::get('/payments/{payment}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt');
    Route::apiResource('payments', PaymentController::class)->only(['index', 'store', 'show']);
    Route::get('/cash-closing', [CashClosingController::class, 'show'])->name('cash-closing');
    Route::post('/cash-closing', [CashClosingController::class, 'store'])->name('cash-closing.close');
    Route::get('/cash-closing/pdf', [CashClosingController::class, 'pdf'])->name('cash-closing.pdf');

    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    Route::get('/reports/payments', [ReportController::class, 'payments'])->name('reports.payments');
    Route::get('/reports/payments/pdf', [ReportController::class, 'paymentsPdf'])->name('reports.payments.pdf');
    Route::get('/reports/patients', [ReportController::class, 'patients'])->name('reports.patients');
    Route::get('/reports/patients/pdf', [ReportController::class, 'patientsPdf'])->name('reports.patients.pdf');
    Route::get('/reports/appointments', [ReportController::class, 'appointments'])->name('reports.appointments');
    Route::get('/reports/appointments/pdf', [ReportController::class, 'appointmentsPdf'])->name('reports.appointments.pdf');
    Route::get('/reports/availability', [ReportController::class, 'availability'])->name('reports.availability');
    Route::get('/reports/availability/pdf', [ReportController::class, 'availabilityPdf'])->name('reports.availability.pdf');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::prefix('notifications')->name('notifications.')->controller(NotificationController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/unread-count', 'unreadCount')->name('unread-count');
        Route::post('/read-all', 'markAllAsRead')->name('read-all');
        Route::patch('/{notification}/read', 'markAsRead')->whereNumber('notification')->name('read');
    });

    Route::prefix('schedule')->name('schedule.')->group(function () {
        Route::get('/available-slots', AvailableSlotController::class)->name('available-slots');
        Route::get('/settings', ScheduleSettingsController::class)->name('settings');
        Route::apiResource('hours', BusinessHourController::class)->parameters(['hours' => 'businessHour']);
        Route::get('/blocks/preview', [ScheduleBlockController::class, 'preview'])->name('blocks.preview');
        Route::post('/blocks/{scheduleBlock}/end-now', [ScheduleBlockController::class, 'endNow'])->name('blocks.end-now');
        Route::get('/blocks/{scheduleBlock}/affected-appointments', [ScheduleBlockController::class, 'affectedAppointments'])->name('blocks.affected-appointments');
        Route::apiResource('blocks', ScheduleBlockController::class)->parameters(['blocks' => 'scheduleBlock']);
    });
});
