<?php

use App\Bots\FeedbackBot\Controllers\TelegramFeedbackController;
use App\Bots\InformerBot\Controllers\InformerBotController;
use Illuminate\Support\Facades\Route;

Route::post(
    config('api.informer_url'),
    InformerBotController::class
);
// Route::post(
//    '7131685700:AAFMPAyrWuITV4Ky8lLeURglhouu6NBUnmM/webhook/update',
//    [TelegramFeedbackController::class, 'handle']
// );
Route::post(
    config('api.feedback_url'),
    TelegramFeedbackController::class
);
