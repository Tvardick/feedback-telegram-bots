<?php

namespace App\Bots\InformerBot\Controllers;

use App\Bots\InformerBot\InformerBotHandler;
use App\Http\Requests\TelegramInformerRequest;

class InformerBotController
{
    public function __construct(
        private readonly InformerBotHandler $informerHandler
    ) {}

    public function __invoke(TelegramInformerRequest $request): void
    {
        $this->informerHandler->handle($request);
    }
}
