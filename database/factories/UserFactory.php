<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'telegram_chat_id' => (string) fake()->unique()->randomNumber(9, true),
            'username' => fake()->userName(),
            'status' => fake()->randomElement(UserStatus::cases()),
            'has_account' => fake()->boolean(),
            'role' => UserRole::CUSTOMER,
            'has_access' => true,
        ];
    }

    public function customer(): static
    {
        return $this->state([
            'role' => UserRole::CUSTOMER,
            'has_access' => true,
        ]);
    }

    public function support(): static
    {
        return $this->state([
            'role' => UserRole::SUPPORT,
            'has_access' => fake()->boolean(80), // 80% have access
        ]);
    }

    public function admin(): static
    {
        return $this->state([
            'role' => UserRole::ADMIN,
            'has_access' => true,
        ]);
    }

    public function withAccount(): static
    {
        return $this->state([
            'has_account' => true,
        ]);
    }

    public function withoutAccount(): static
    {
        return $this->state([
            'has_account' => false,
        ]);
    }

    public function blocked(): static
    {
        return $this->state([
            'has_access' => false,
        ]);
    }
}
