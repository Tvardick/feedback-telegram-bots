<?php

use App\Http\Controllers\TelegramAuthController;
use Illuminate\Support\Facades\Route;

Route::middleware(['throttle:auth'])->group(function () {
    Route::get('telegram-auth', [TelegramAuthController::class, 'showAuthForm'])
        ->name('telegram.auth.form');
    Route::post('telegram-auth', [TelegramAuthController::class, 'authenticate'])
        ->name('telegram.auth.submit');
});
