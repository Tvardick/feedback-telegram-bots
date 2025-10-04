<?php

namespace Database\Factories;

use App\Enums\ChatHistoryState;
use App\Models\Group;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ChatHistory>
 */
class ChatHistoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $states = [ChatHistoryState::ACTIVE, ChatHistoryState::CLOSED, ChatHistoryState::PENDING];
        $state = fake()->randomElement($states);
        
        // If closed, set closed_at timestamp
        $closedAt = $state === ChatHistoryState::CLOSED 
            ? fake()->dateTimeBetween('-30 days', 'now') 
            : null;

        return [
            'user_id' => User::factory(),
            'group_id' => Group::factory(),
            'state' => $state,
            'closed_at' => $closedAt,
            'created_at' => fake()->dateTimeBetween('-30 days', 'now'),
            'updated_at' => fake()->dateTimeBetween('-1 days', 'now'),
        ];
    }

    public function active(): static
    {
        return $this->state([
            'state' => ChatHistoryState::ACTIVE,
            'closed_at' => null,
        ]);
    }

    public function closed(): static
    {
        return $this->state([
            'state' => ChatHistoryState::CLOSED,
            'closed_at' => fake()->dateTimeBetween('-30 days', 'now'),
        ]);
    }

    public function pending(): static
    {
        return $this->state([
            'state' => ChatHistoryState::PENDING,
            'closed_at' => null,
        ]);
    }

    public function forUser(User $user): static
    {
        return $this->state([
            'user_id' => $user->id,
        ]);
    }

    public function forGroup(Group $group): static
    {
        return $this->state([
            'group_id' => $group->id,
        ]);
    }

    public function recentlyCreated(): static
    {
        return $this->state([
            'created_at' => fake()->dateTimeBetween('-1 hour', 'now'),
            'updated_at' => fake()->dateTimeBetween('-30 minutes', 'now'),
        ]);
    }

    public function longRunning(): static
    {
        return $this->state([
            'created_at' => fake()->dateTimeBetween('-7 days', '-1 day'),
            'updated_at' => fake()->dateTimeBetween('-1 day', 'now'),
        ]);
    }
}