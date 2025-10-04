<?php

namespace App\Services;

use App\Models\PaymentReminder;
use App\Repositories\Contracts\PaymentReminderRepositoryInterface;
use Carbon\Carbon;

class PaymentReminderLogicService
{
    public function __construct(
        private PaymentReminderRepositoryInterface $paymentReminderRepository
    ) {}

    /**
     * Determine if reminder should be sent for a specific type
     */
    public function shouldSendReminder(PaymentReminder $reminder): string|false
    {
        if (! $reminder->enabled || ! $reminder->next_charge_date) {
            return false;
        }

        $daysUntilCharge = $reminder->getDaysUntilCharge();
        $today = Carbon::today()->toDateString();

        // За 3 дні до списання
        if ($daysUntilCharge === 3) {
            if ($this->canSendReminderType($reminder, '3_days', $today)) {
                return '3_days';
            }
        }

        // За 1 день до списання
        if ($daysUntilCharge === 1) {
            if ($this->canSendReminderType($reminder, '1_day', $today)) {
                return '1_day';
            }
        }

        return false;
    }

    /**
     * Check if specific reminder type can be sent
     */
    private function canSendReminderType(PaymentReminder $reminder, string $type, string $today): bool
    {
        // Якщо нагадування ще не відправлялось
        if (is_null($reminder->last_reminder_sent)) {
            return true;
        }

        // Якщо останнє нагадування було не сьогодні
        if ($reminder->last_reminder_sent !== $today) {
            return true;
        }

        // Якщо сьогодні відправлялось, але іншого типу
        if ($reminder->last_reminder_type !== $type) {
            return true;
        }

        return false;
    }

    /**
     * Check if user has insufficient funds for monthly payment
     */
    public function hasInsufficientFunds(array $balanceData, float $monthlyCost): bool
    {
        // Якщо є помилка в отриманні балансу, вважаємо що коштів недостатньо
        if (isset($balanceData['error'])) {
            return true;
        }

        $currentBalance = (float) ($balanceData['balance'] ?? 0);

        return $currentBalance < $monthlyCost;
    }

    /**
     * Check if billing data should be updated
     */
    public function shouldUpdateBillingData(PaymentReminder $reminder): bool
    {
        return $reminder->needsBillingDataUpdate();
    }

    /**
     * Get reminders that need processing today
     */
    public function getRemindersForProcessing(): \Illuminate\Support\Collection
    {
        return $this->paymentReminderRepository->getNeedingProcessing();
    }

    /**
     * Calculate how much money is needed for payment
     */
    public function calculateNeededAmount(float $currentBalance, float $monthlyCost): float
    {
        $needed = $monthlyCost - $currentBalance;

        return max(0, $needed);
    }

    /**
     * Get priority level for reminder (higher number = higher priority)
     */
    public function getReminderPriority(PaymentReminder $reminder): int
    {
        $daysUntilCharge = $reminder->getDaysUntilCharge();

        return match ($daysUntilCharge) {
            1 => 3,      // Highest priority - 1 day left
            2 => 2,      // Medium priority - 2 days left
            3 => 1,      // Low priority - 3 days left
            default => 0 // No priority
        };
    }

    /**
     * Check if reminder is in valid time window (not too early, not too late)
     */
    public function isInValidTimeWindow(PaymentReminder $reminder): bool
    {
        if (! $reminder->next_charge_date) {
            return false;
        }

        $daysUntilCharge = $reminder->getDaysUntilCharge();

        // Нагадування надсилаємо тільки за 3 або 1 день
        return in_array($daysUntilCharge, [1, 3]);
    }

    /**
     * Check if reminder was recently processed to avoid spam
     */
    public function wasRecentlyProcessed(PaymentReminder $reminder, int $hoursThreshold = 1): bool
    {
        if (! $reminder->last_reminder_sent) {
            return false;
        }

        $lastSent = Carbon::parse($reminder->last_reminder_sent);
        $threshold = Carbon::now()->subHours($hoursThreshold);

        return $lastSent->gte($threshold);
    }

    /**
     * Get statistics for reminders processing
     */
    public function getProcessingStats(): array
    {
        return $this->paymentReminderRepository->getProcessingStats();
    }

    /**
     * Validate reminder data completeness
     */
    public function isValidForProcessing(PaymentReminder $reminder): bool
    {
        return $reminder->enabled
            && ! is_null($reminder->total_monthly_cost)
            && $reminder->total_monthly_cost > 0
            && ! is_null($reminder->next_charge_date)
            && $reminder->user
            && ! empty($reminder->user->telegram_chat_id);
    }
}
