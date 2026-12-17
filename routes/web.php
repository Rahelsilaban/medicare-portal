<?php

use App\Http\Controllers\LabFileController;
use Illuminate\Support\Facades\Route;

Route::get('/files/lab/{labResult}', LabFileController::class)
    ->middleware(['signed:relative', 'throttle:30,1'])
    ->whereNumber('labResult')
    ->name('lab-results.file');

Route::view('/{any?}', 'welcome')->where('any', '^(?!api).*$');
