<?php

namespace App\Repositories\Contracts;

use App\DTO\Telegram\TelegramUserDTO;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface UserRepositoryInterface
{
    public function findByTelegramId(string $telegram_id): ?User;

    public function create(array $data): User;

    public function update(User $user, array $data): User;

    public function findOrCreateByTelegramId(string $telegram_id, TelegramUserDTO $data): User;

    public function getSupportsWithAccess(): Collection;

    public function getSupportsWithoutAccess(): Collection;

    public function blockUser(User $user): bool;

    public function unblockUser(User $user): bool;

    public function changeUserRole(User $user, UserRole $role): User;

    public function changeUserStatus(User $user, UserStatus $state): User;

    public function hasOpenChat(User $user): bool;
}
