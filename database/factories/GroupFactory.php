<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Group>
 */
class GroupFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company() . ' Support',
            'chat_id' => '-100' . fake()->unique()->randomNumber(9, true),
            'invite_link' => 'https://t.me/+' . fake()->unique()->regexify('[A-Za-z0-9_-]{22}'),
        ];
    }

    public function withSpecificName(string $name): static
    {
        return $this->state([
            'name' => $name,
        ]);
    }

    public function mainSupport(): static
    {
        return $this->state([
            'name' => 'Main Support Group',
            'chat_id' => '-1001234567890',
        ]);
    }

    public function technicalSupport(): static
    {
        return $this->state([
            'name' => 'Technical Support Group',
            'chat_id' => '-1001234567891',
        ]);
    }

    public function billingSupport(): static
    {
        return $this->state([
            'name' => 'Billing Support Group',
            'chat_id' => '-1001234567892',
        ]);
    }

    public function withoutInviteLink(): static
    {
        return $this->state([
            'invite_link' => 'https://t.me/+' . fake()->unique()->regexify('[A-Za-z0-9_-]{22}'),
        ]);
    }
}