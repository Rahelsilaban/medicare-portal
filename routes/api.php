<?php

use App\Http\Controllers\Api\V1\Auth\EmailOtpController;
use App\Http\Controllers\Api\V1\Patient\ProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => ['status' => 'ok']);

    Route::prefix('auth')->middleware('auth:sanctum')->group(function () {
        Route::post('otp/send', [EmailOtpController::class, 'send'])
            ->middleware('throttle:otp-send');

        Route::post('otp/verify', [EmailOtpController::class, 'verify'])
            ->middleware('throttle:otp-verify');
    });

   Route::prefix('patient')
    ->middleware(['auth:sanctum', 'verified', 'role:patient'])
    ->group(function () {
        Route::get('profile', [ProfileController::class, 'show']);
        Route::put('profile', [ProfileController::class, 'update']);
    });
});
