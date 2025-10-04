<?php

namespace App\Repositories;

use App\Models\PaymentReminder;
use App\Models\User;
use App\Repositories\Contracts\PaymentReminderRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class PaymentReminderRepository implements PaymentReminderRepositoryInterface
{
    public function find(string $id): ?PaymentReminder
    {
        return PaymentReminder::find($id);
    }

    public function findByUser(User $user): ?PaymentReminder
    {
        return PaymentReminder::where('user_id', $user->id)->first();
    }

    public function findByUserId(string $userId): ?PaymentReminder
    {
        return PaymentReminder::where('user_id', $userId)->first();
    }

    public function create(array $data): PaymentReminder
    {
        return PaymentReminder::create($data);
    }

    public function update(PaymentReminder $reminder, array $data): bool
    {
        return $reminder->update($data);
    }

    public function delete(PaymentReminder $reminder): bool
    {
        return $reminder->delete();
    }

    public function firstOrCreate(array $attributes, array $values = []): PaymentReminder
    {
        return PaymentReminder::firstOrCreate($attributes, $values);
    }

    public function getEnabled(): Collection
    {
        return PaymentReminder::enabled()->get();
    }

    public function getEnabledWithUser(): Collection
    {
        return PaymentReminder::with('user')->enabled()->get();
    }

    public function getNeedingProcessing(): Collection
    {
        return PaymentReminder::with('user')
            ->enabled()
            ->whereNotNull('next_charge_date')
            ->get();
    }

    public function getWithOutdatedBillingData(): Collection
    {
        return PaymentReminder::enabled()
            ->where(function ($query) {
                $query->whereNull('billing_data_updated_at')
                    ->orWhere('billing_data_updated_at', '<', Carbon::now()->subHours(12));
            })
            ->get();
    }

    public function getDueForThreeDayReminder(): Collection
    {
        $targetDate = Carbon::today()->addDays(3)->toDateString();

        return PaymentReminder::enabled()
            ->whereDate('next_charge_date', $targetDate)
            ->where(function ($query) {
                $query->where(function ($subQuery) {
                    $subQuery->whereNull('last_reminder_sent')
                        ->orWhere('last_reminder_type', '!=', '3_day')
                        ->orWhereDate('last_reminder_sent', '!=', Carbon::today());
                });
            })
            ->get();
    }

    public function getDueForOneDayReminder(): Collection
    {
        $targetDate = Carbon::today()->addDays(1)->toDateString();

        return PaymentReminder::enabled()
            ->whereDate('next_charge_date', $targetDate)
            ->where(function ($query) {
                $query->where(function ($subQuery) {
                    $subQuery->whereNull('last_reminder_sent')
                        ->orWhere('last_reminder_type', '!=', '1_day')
                        ->orWhereDate('last_reminder_sent', '!=', Carbon::today());
                });
            })
            ->get();
    }

    public function processInChunks(int $chunkSize, callable $callback): void
    {
        PaymentReminder::with('user')
            ->enabled()
            ->where(function ($query) {
                $query->whereNotNull('next_charge_date')
                    ->orWhereNull('billing_data_updated_at')
                    ->orWhere('billing_data_updated_at', '<', Carbon::now()->subHours(24));
            })
            ->chunk($chunkSize, $callback);
    }

    public function processAllEnabledInChunks(int $chunkSize, callable $callback): void
    {
        PaymentReminder::with('user')
            ->enabled()
            ->chunk($chunkSize, $callback);
    }

    public function getProcessingStats(): array
    {
        $totalEnabled = PaymentReminder::enabled()->count();
        $needProcessing = PaymentReminder::enabled()
            ->whereNotNull('next_charge_date')
            ->count();

        $outdatedBillingData = PaymentReminder::enabled()
            ->where(function ($query) {
                $query->whereNull('billing_data_updated_at')
                    ->orWhere('billing_data_updated_at', '<', Carbon::now()->subHours(12));
            })
            ->count();

        $threeDayReminders = $this->getDueForThreeDayReminder()->count();
        $oneDayReminders = $this->getDueForOneDayReminder()->count();

        return [
            'total_enabled' => $totalEnabled,
            'need_processing' => $needProcessing,
            'outdated_billing_data' => $outdatedBillingData,
            'three_day_reminders' => $threeDayReminders,
            'one_day_reminders' => $oneDayReminders,
        ];
    }

    public function enableForUser(User $user): PaymentReminder
    {
        $reminder = $this->firstOrCreate(['user_id' => $user->id]);
        $this->update($reminder, ['enabled' => true]);

        return $reminder->fresh();
    }

    public function disableForUser(User $user): bool
    {
        $reminder = $this->findByUser($user);

        if ($reminder) {
            return $this->update($reminder, ['enabled' => false]);
        }

        return true;
    }

    public function toggleForUser(User $user): PaymentReminder
    {
        $reminder = $this->firstOrCreate(['user_id' => $user->id]);
        $newStatus = ! $reminder->enabled;
        $this->update($reminder, ['enabled' => $newStatus]);

        return $reminder->fresh();
    }
}
