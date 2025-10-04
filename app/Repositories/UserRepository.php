<?php

namespace App\Repositories;

use App\DTO\Telegram\TelegramUserDTO;
use App\Enums\ChatHistoryState;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

class UserRepository implements UserRepositoryInterface
{
    public function findByTelegramId(string $telegram_id): ?User
    {
        return User::where('telegram_chat_id', $telegram_id)->first();
    }

    public function create(array $data): User
    {
        $user = User::create($data);

        Log::info('New user created', [
            'user_id' => $user->id,
            'telegram_chat_id' => $user->telegram_chat_id,
            'username' => $user->username,
            'role' => $user->role,
        ]);

        return $user;
    }

    public function update(User $user, array $data): User
    {
        $user->update($data);

        Log::info('User updated', [
            'user_id' => $user->id,
            'updated_fields' => array_keys($data),
        ]);

        return $user->fresh();
    }

    public function findOrCreateByTelegramId(string $telegram_id, TelegramUserDTO $data): User
    {
        return User::firstOrCreate(
            ['telegram_chat_id' => $telegram_id],
            [
                'telegram_chat_id' => $data->id,
                'username' => $data->getDisplayedName(),
                'role' => UserRole::CUSTOMER,
                'status' => UserStatus::ACTIVE,
            ]
        );
    }

    public function getSupportsWithAccess(): Collection
    {
        return User::supportsWithAccess()->get();
    }

    public function getSupportsWithoutAccess(): Collection
    {
        return User::supportsWithoutAccess()->get();
    }

    public function blockUser(User $user): bool
    {
        try {
            $user->update(['has_access' => false]);

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to block user: '.$e->getMessage());

            return false;
        }
    }

    public function unblockUser(User $user): bool
    {
        try {
            $user->update(['has_access' => true]);

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to unblock user: '.$e->getMessage());

            return false;
        }
    }

    public function changeUserRole(User $user, UserRole $role): User
    {
        $user->update(['role' => $role]);

        return $user;
    }

    public function changeUserStatus(User $user, UserStatus $status): User
    {
        $user->update(['status' => $status]);

        return $user;
    }

    public function hasOpenChat(User $user): bool
    {
        return $user->chatHistories()->where('state', ChatHistoryState::activeStates())->exists();
    }
}
