<?php

namespace Database\Factories;

use App\Enums\GroupStatus;
use App\Models\Group;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\GroupState>
 */
class GroupStateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'group_id' => Group::factory(),
            'user_id' => null,
            'state' => GroupStatus::FREE,
        ];
    }

    public function free(): static
    {
        return $this->state([
            'state' => GroupStatus::FREE,
            'user_id' => null,
        ]);
    }

    public function busy(): static
    {
        return $this->state([
            'state' => GroupStatus::BUSY,
            'user_id' => User::factory(),
        ]);
    }

    public function busyWithUser(User $user): static
    {
        return $this->state([
            'state' => GroupStatus::BUSY,
            'user_id' => $user->id,
        ]);
    }

    public function forGroup(Group $group): static
    {
        return $this->state([
            'group_id' => $group->id,
        ]);
    }
}