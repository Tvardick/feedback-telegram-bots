<?php

namespace App\Repositories\Contracts;

use App\Models\Group;

interface GroupRepositoryInterface
{
    public function findByTelegramChatId(int $telegramChatId): ?Group;

    public function findById(int $id): ?Group;

    public function getFreeGroup(): ?Group;

    public function getAllGroups();
}
