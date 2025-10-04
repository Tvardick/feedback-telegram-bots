<?php

namespace App\Bots\FeedbackBot\Actions;

use App\Contracts\TelegramActionInterface;
use App\DTO\Telegram\EditedMessageUpdateDTO;
use App\DTO\Telegram\TelegramUpdateDTO;
use App\Models\User;
use App\Services\EditedMessageService;

class EditedMessageAction implements TelegramActionInterface
{
    public function __construct(
        private readonly EditedMessageService $editedMessageService,
    ) {}

    public function canHandle(TelegramUpdateDTO $updates): bool
    {
        return $updates instanceof EditedMessageUpdateDTO;
    }

    public function handle(TelegramUpdateDTO $updates, User $user): void
    {
        if (! $updates instanceof EditedMessageUpdateDTO) {
            return;
        }

        $this->editedMessageService->processEditedMessage($updates, $user);
    }
}
