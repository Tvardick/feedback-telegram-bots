<?php

namespace App\Services;

use App\Models\PaymentReminder;
use App\Repositories\Contracts\PaymentReminderRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class PaymentReminderDataCollector
{
    public function __construct(
        private readonly BillingApiFacade $billingApi,
        private PaymentReminderRepositoryInterface $paymentReminderRepository
    ) {}

    /**
     * Update user billing data from API
     */
    public function updateUserBillingData(PaymentReminder $reminder): void
    {
        $user = $reminder->user;

        try {
            // Отримуємо дані з API
            $tariff = $this->billingApi->getTariffInfo($user->telegram_chat_id);
            $tariffDate = $this->billingApi->getTariffDate($user->telegram_chat_id);
            $additionalService = $this->billingApi->getAdditionalServiceTariff($user->telegram_chat_id);

            // Обчислюємо вартості
            $internetCost = $this->parseNumericValue($tariff['tariff_value'] ?? 0);
            $additionalCost = $this->calculateAdditionalServiceCost($additionalService);
            $totalCost = $internetCost + $additionalCost;

            // Підготовуємо дані для оновлення
            $updateData = [
                'internet_tariff_name' => $tariff['tariff_name'] ?? null,
                'internet_tariff_cost' => $internetCost,
                'additional_tariff_name' => $this->getAdditionalServiceName($additionalService),
                'additional_tariff_cost' => $additionalCost > 0 ? $additionalCost : null,
                'total_monthly_cost' => $totalCost,
                'next_charge_date' => $this->parseDate($tariffDate['tariff_date'] ?? $tariff['tariff_date'] ?? null),
            ];

            // Оновлюємо дані в моделі
            $reminder->updateBillingData($updateData);

            Log::info('Payment reminder billing data updated successfully', [
                'user_id' => $user->id,
                'telegram_chat_id' => $user->telegram_chat_id,
                'total_cost' => $totalCost,
                'next_charge_date' => $updateData['next_charge_date']?->format('Y-m-d'),
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to update billing data for payment reminder', [
                'user_id' => $user->id,
                'telegram_chat_id' => $user->telegram_chat_id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Не кидаємо виключення, щоб не зупиняти обробку інших користувачів
        }
    }

    /**
     * Batch update billing data for multiple reminders
     */
    public function batchUpdateBillingData(iterable $reminders): array
    {
        $stats = [
            'processed' => 0,
            'updated' => 0,
            'errors' => 0,
        ];

        foreach ($reminders as $reminder) {
            $stats['processed']++;

            try {
                $this->updateUserBillingData($reminder);
                $stats['updated']++;
            } catch (\Exception $e) {
                $stats['errors']++;
                Log::error('Batch update failed for reminder', [
                    'reminder_id' => $reminder->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $stats;
    }

    /**
     * Parse numeric value from API response
     */
    private function parseNumericValue(mixed $value): float
    {
        if (is_null($value) || $value === 'null') {
            return 0.0;
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        // Try to extract numeric value from string
        $cleaned = preg_replace('/[^\d.]/', '', (string) $value);

        return is_numeric($cleaned) ? (float) $cleaned : 0.0;
    }

    /**
     * Calculate additional service cost
     */
    private function calculateAdditionalServiceCost(array $additionalService): float
    {
        $serviceName = $additionalService['tariff_name'] ?? null;

        if (is_null($serviceName) || $serviceName === 'null') {
            return 0.0;
        }

        return $this->parseNumericValue($additionalService['tariff_value'] ?? 0);
    }

    /**
     * Get additional service name or null
     */
    private function getAdditionalServiceName(array $additionalService): ?string
    {
        $serviceName = $additionalService['tariff_name'] ?? null;

        if (is_null($serviceName) || $serviceName === 'null') {
            return null;
        }

        return $serviceName;
    }

    /**
     * Parse date from API response
     */
    private function parseDate(?string $dateString): ?Carbon
    {
        if (empty($dateString) || $dateString === 'null') {
            return null;
        }

        try {
            return Carbon::parse($dateString);
        } catch (\Exception $e) {
            Log::warning('Failed to parse date from API response', [
                'date_string' => $dateString,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Check if reminder needs data update
     */
    public function needsDataUpdate(PaymentReminder $reminder): bool
    {
        return $reminder->needsBillingDataUpdate();
    }

    /**
     * Get outdated reminders that need data refresh
     */
    public function getOutdatedReminders(): \Illuminate\Support\Collection
    {
        return $this->paymentReminderRepository->getWithOutdatedBillingData();
    }
}
