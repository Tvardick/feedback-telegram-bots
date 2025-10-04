<?php

namespace App\Services;

use App\DTO\Telegram\TelegramUpdateDTO;
use App\Exceptions\UserLevelException;
use App\Models\Group;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;

class TelegramValidationService
{
    public function __construct(
        private UserRepositoryInterface $userRepository
    ) {}

    public function validateUserAccess(User $user): void
    {
        if ($user->status->isInactive()) {
            throw new UserLevelException(__('messages.access_denied'));
        }
    }

    public function validateWorkingHours(): void
    {
        $startWorking = '08:00:00';
        $endWorking = '23:00:00';

        $now = now()->toTimeString();

        if ($now < $startWorking || $now > $endWorking) {
            throw new UserLevelException(__('messages.working_hours'));
        }
    }

    public function validateAccessByRole(TelegramUpdateDTO $dto, User $user): void
    {
        if (Group::where('chat_id', $dto->chat_id)->exists() && $user->role->isCustomer()) {
            throw new UserLevelException(__('messages.wrong_role'));
        }
    }

    public function rejectMessageInFeedbackGroup(TelegramUpdateDTO $dto): void
    {
        if ($dto->chat_id === config('telegram.channels.feedback_bot.feedback_group')) {
            throw new UserLevelException(__('messages.wrong_role'));
        }
    }
}
