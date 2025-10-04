<?php

namespace App\Repositories;

use App\Models\Group;
use App\Repositories\Contracts\GroupRepositoryInterface;

class GroupRepository implements GroupRepositoryInterface
{
    public function findByTelegramChatId(int $telegramChatId): ?Group
    {
        return Group::where('chat_id', $telegramChatId)->first();
    }

    public function findById(int $id): ?Group
    {
        return Group::find($id);
    }

    public function getFreeGroup(): ?Group
    {
        return Group::whereDoesntHave('groupStates', function ($query) {
            $query->whereNotNull('user_id');
        })->first();
    }

    public function getAllGroups()
    {
        return Group::all();
    }
}
