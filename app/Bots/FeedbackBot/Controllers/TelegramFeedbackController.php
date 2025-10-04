<?php

namespace App\Bots\FeedbackBot\Controllers;

use App\Bots\FeedbackBot\TelegramFeedbackHandler;
use App\Http\Requests\TelegramFeedbackRequest;

class TelegramFeedbackController
{
    public function __construct(
        private readonly TelegramFeedbackHandler $feedbackHandler
    ) {}

    public function __invoke(TelegramFeedbackRequest $request): void
    {
        $this->feedbackHandler->handle($request);
    }
}
