<?php

use App\Http\Controllers\Api\V1\AdminLabResultController;
use App\Http\Controllers\Api\V1\AppointmentController;
use App\Http\Controllers\Api\V1\Auth\EmailOtpController;
use App\Http\Controllers\Api\V1\DoctorAppointmentController;
use App\Http\Controllers\Api\V1\DoctorController;
use App\Http\Controllers\Api\V1\LabResultController;
use App\Http\Controllers\Api\V1\MedicalRecordController;
use App\Http\Controllers\Api\V1\Patient\ProfileController;
use App\Http\Controllers\Api\V1\VisitController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v1')->group(function () {

    Route::get('/health', fn () => ['status' => 'ok']);

    // Authentication
    Route::prefix('auth')
        ->middleware('auth:sanctum')
        ->group(function () {
            Route::post('otp/send', [EmailOtpController::class, 'send'])
                ->middleware('throttle:otp-send');

            Route::post('otp/verify', [EmailOtpController::class, 'verify'])
                ->middleware('throttle:otp-verify');
        });

    // Doctor
    Route::prefix('doctor')
        ->middleware(['auth:sanctum', 'verified', 'role:doctor'])
        ->name('api.v1.doctor.')
        ->group(function () {
            Route::get('appointments', [DoctorAppointmentController::class, 'index'])
                ->name('appointments.index');

            Route::patch('appointments/{appointment}/start', [DoctorAppointmentController::class, 'start'])
                ->whereNumber('appointment')
                ->name('appointments.start');

            Route::post('appointments/{appointment}/record', [MedicalRecordController::class, 'store'])
                ->whereNumber('appointment')
                ->name('appointments.record');
        });

    // Patient
    Route::prefix('patient')
        ->middleware(['auth:sanctum', 'verified', 'role:patient'])
        ->group(function () {
            Route::get('profile', [ProfileController::class, 'show']);
            Route::put('profile', [ProfileController::class, 'update']);

            // Appointments
            Route::post('appointments', [AppointmentController::class, 'store'])
                ->middleware('throttle:10,1')
                ->name('api.v1.appointments.store');

            Route::get('appointments', [AppointmentController::class, 'index'])
                ->name('api.v1.appointments.index');

            Route::patch('appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])
                ->whereNumber('appointment')
                ->name('api.v1.appointments.cancel');

            Route::patch('appointments/{appointment}/reschedule', [AppointmentController::class, 'reschedule'])
                ->middleware('throttle:10,1')
                ->whereNumber('appointment')
                ->name('appointments.reschedule');

            // Medical Visits
            Route::get('visits', [VisitController::class, 'index'])
                ->name('visits.index');

            Route::get('visits/{medicalRecord}', [VisitController::class, 'show'])
                ->whereNumber('medicalRecord')
                ->name('visits.show');
        });

    // Doctor listing and available slots (patient access)
    Route::middleware(['auth:sanctum', 'verified', 'role:patient'])
        ->group(function () {
            Route::get('doctors', [DoctorController::class, 'index'])
                ->name('api.v1.doctors.index');

            Route::get('doctors/{doctor}/slots', [DoctorController::class, 'slots'])
                ->whereNumber('doctor')
                ->name('api.v1.doctors.slots');
        });

    // Admin
    Route::prefix('admin')
        ->middleware(['auth:sanctum', 'verified', 'role:admin'])
        ->name('api.v1.admin.')
        ->group(function () {
            Route::post('lab-results', [AdminLabResultController::class, 'store'])
                ->name('lab-results.store');
        });

    // Lab Results download link
    Route::middleware(['auth:sanctum', 'verified', 'throttle:30,1'])
        ->group(function () {
            Route::get('lab-results/{labResult}/download-link', [LabResultController::class, 'link'])
                ->whereNumber('labResult')
                ->name('api.v1.lab-results.link');
        });
});
