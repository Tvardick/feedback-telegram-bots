<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $user_id
 * @property bool $enabled
 * @property string|null $internet_tariff_name
 * @property float|null $internet_tariff_cost
 * @property string|null $additional_tariff_name
 * @property float|null $additional_tariff_cost
 * @property float|null $total_monthly_cost
 * @property Carbon|null $next_charge_date
 * @property string|null $last_reminder_sent
 * @property string|null $last_reminder_type
 * @property float|null $last_balance_check
 * @property Carbon|null $billing_data_updated_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 */
class PaymentReminder extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'user_id',
        'enabled',
        'internet_tariff_name',
        'internet_tariff_cost',
        'additional_tariff_name',
        'additional_tariff_cost',
        'total_monthly_cost',
        'next_charge_date',
        'last_reminder_sent',
        'last_reminder_type',
        'last_balance_check',
        'billing_data_updated_at',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'internet_tariff_cost' => 'decimal:2',
        'additional_tariff_cost' => 'decimal:2',
        'total_monthly_cost' => 'decimal:2',
        'last_balance_check' => 'decimal:2',
        'next_charge_date' => 'date',
        'billing_data_updated_at' => 'datetime',
    ];

    /**
     * Relationship with User
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope for enabled reminders only
     */
    public function scopeEnabled($query)
    {
        return $query->where('enabled', true);
    }

    /**
     * Scope for reminders that need processing
     */
    public function scopeNeedProcessing($query)
    {
        return $query->enabled()
            ->whereNotNull('next_charge_date')
            ->where('next_charge_date', '>=', Carbon::today())
            ->where('next_charge_date', '<=', Carbon::today()->addDays(3));
    }

    /**
     * Scope for outdated billing data
     */
    public function scopeOutdatedBillingData($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('billing_data_updated_at')
                ->orWhere('billing_data_updated_at', '<', Carbon::now()->subHours(24));
        });
    }

    /**
     * Check if billing data needs updating (older than 24 hours)
     */
    public function needsBillingDataUpdate(): bool
    {
        return $this->billing_data_updated_at === null ||
               $this->billing_data_updated_at->lt(Carbon::now()->subHours(6));
    }

    /**
     * Get days until next charge
     */
    public function getDaysUntilCharge(): int
    {
        if (! $this->next_charge_date) {
            return -1;
        }

        return Carbon::today()->diffInDays($this->next_charge_date, false);
    }

    /**
     * Check if reminder should be sent for specific type
     */
    public function shouldSendReminder(string $type): bool
    {
        $today = Carbon::today()->toDateString();
        $daysUntilCharge = $this->getDaysUntilCharge();

        if ($type === '3_days' && $daysUntilCharge === 3) {
            return $this->last_reminder_sent !== $today ||
                   $this->last_reminder_type !== '3_days';
        }

        if ($type === '1_day' && $daysUntilCharge === 1) {
            return $this->last_reminder_sent !== $today ||
                   $this->last_reminder_type !== '1_day';
        }

        return false;
    }

    /**
     * Check if has additional services
     */
    public function hasAdditionalServices(): bool
    {
        return ! is_null($this->additional_tariff_name) &&
               $this->additional_tariff_name !== 'null' &&
               $this->additional_tariff_cost > 0;
    }

    /**
     * Get formatted total cost
     */
    public function getFormattedTotalCost(): string
    {
        return number_format($this->total_monthly_cost ?? 0, 2).' грн';
    }

    /**
     * Mark reminder as sent
     */
    public function markReminderSent(string $type, float $balance): void
    {
        $this->update([
            'last_reminder_sent' => Carbon::today()->toDateString(),
            'last_reminder_type' => $type,
            'last_balance_check' => $balance,
        ]);
    }

    /**
     * Update billing data
     */
    public function updateBillingData(array $data): void
    {
        $this->update(array_merge($data, [
            'billing_data_updated_at' => Carbon::now(),
        ]));
    }
}
