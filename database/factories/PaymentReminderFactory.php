<?php

namespace Database\Factories;

use App\Models\PaymentReminder;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaymentReminderFactory extends Factory
{
    protected $model = PaymentReminder::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'enabled' => true,
            'internet_tariff_name' => fake()->randomElement(['ОПТИМАЛЬНИЙ', 'УЛЬТРА', 'МАКСИМУМ', 'ПРЕМІУМ']),
            'internet_tariff_cost' => fake()->randomFloat(2, 190, 340),
            'additional_tariff_name' => null,
            'additional_tariff_cost' => null,
            'total_monthly_cost' => function (array $attributes) {
                return $attributes['internet_tariff_cost'] + ($attributes['additional_tariff_cost'] ?? 0);
            },
            'next_charge_date' => Carbon::now()->addDays(10), // Дефолт: через 10 днів
            'last_reminder_sent' => null,
            'last_reminder_type' => null,
            'last_balance_check' => null,
            'billing_data_updated_at' => Carbon::now()->subHour(),
        ];
    }

    /**
     * Reminder with additional TV service
     */
    public function withAdditionalService(): static
    {
        return $this->state(function (array $attributes) {
            $additionalCost = fake()->randomFloat(2, 50, 150);
            return [
                'additional_tariff_name' => 'Цифрове ТВ Преміум',
                'additional_tariff_cost' => $additionalCost,
                'total_monthly_cost' => $attributes['internet_tariff_cost'] + $additionalCost,
            ];
        });
    }

    /**
     * Reminder that needs notification in 3 days
     */
    public function needsThreeDayNotification(): static
    {
        return $this->state(function () {
            return [
                'next_charge_date' => Carbon::now()->addDays(3),
                'last_reminder_sent' => null,
                'last_reminder_type' => null,
            ];
        });
    }

    /**
     * Reminder that needs notification in 1 day
     */
    public function needsOneDayNotification(): static
    {
        return $this->state(function () {
            return [
                'next_charge_date' => Carbon::now()->addDays(1),
                'last_reminder_sent' => Carbon::yesterday()->toDateString(),
                'last_reminder_type' => '3_days', // Already sent 3-day reminder
            ];
        });
    }

    /**
     * Reminder that already sent notification today
     */
    public function alreadyNotifiedToday(): static
    {
        return $this->state(function () {
            return [
                'next_charge_date' => Carbon::now()->addDays(3),
                'last_reminder_sent' => Carbon::today()->toDateString(),
                'last_reminder_type' => '3_days',
            ];
        });
    }

    /**
     * Disabled reminder
     */
    public function disabled(): static
    {
        return $this->state(function () {
            return [
                'enabled' => false,
            ];
        });
    }

    /**
     * Reminder with outdated billing data
     */
    public function withOutdatedBillingData(): static
    {
        return $this->state(function () {
            return [
                'billing_data_updated_at' => Carbon::now()->subDays(2),
            ];
        });
    }
}