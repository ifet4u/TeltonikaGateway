<?php

use App\Http\Controllers\Api\SmsController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->middleware(['auth:sanctum', 'throttle:60,1'])
    ->group(function (): void {
        Route::post('/sms/send', [SmsController::class, 'send'])
            ->middleware('abilities:sms:send');

        Route::get('/sms/outgoing/{id}', [SmsController::class, 'outgoing'])
            ->whereNumber('id')
            ->middleware('abilities:sms:read');

        Route::get('/sms/incoming', [SmsController::class, 'incoming'])
            ->middleware('abilities:sms:read');

        Route::get('/health', [SmsController::class, 'health'])
            ->middleware('abilities:sms:health');
    });
