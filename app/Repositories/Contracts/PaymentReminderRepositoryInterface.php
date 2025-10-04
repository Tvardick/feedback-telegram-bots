<?php

namespace App\Repositories\Contracts;

use App\Models\PaymentReminder;
use App\Models\User;
use Illuminate\Support\Collection;

interface PaymentReminderRepositoryInterface
{
    /**
     * Find payment reminder by ID
     */
    public function find(string $id): ?PaymentReminder;

    /**
     * Find payment reminder by user
     */
    public function findByUser(User $user): ?PaymentReminder;

    /**
     * Find payment reminder by user ID
     */
    public function findByUserId(string $userId): ?PaymentReminder;

    /**
     * Create new payment reminder
     */
    public function create(array $data): PaymentReminder;

    /**
     * Update payment reminder
     */
    public function update(PaymentReminder $reminder, array $data): bool;

    /**
     * Delete payment reminder
     */
    public function delete(PaymentReminder $reminder): bool;

    /**
     * First or create payment reminder
     */
    public function firstOrCreate(array $attributes, array $values = []): PaymentReminder;

    /**
     * Get all enabled reminders
     */
    public function getEnabled(): Collection;

    /**
     * Get enabled reminders with user relationship
     */
    public function getEnabledWithUser(): Collection;

    /**
     * Get reminders that need processing (enabled + have next_charge_date)
     */
    public function getNeedingProcessing(): Collection;

    /**
     * Get reminders with outdated billing data
     */
    public function getWithOutdatedBillingData(): Collection;

    /**
     * Get reminders due for 3-day notification
     */
    public function getDueForThreeDayReminder(): Collection;

    /**
     * Get reminders due for 1-day notification
     */
    public function getDueForOneDayReminder(): Collection;

    /**
     * Process reminders in chunks
     */
    public function processInChunks(int $chunkSize, callable $callback): void;

    /**
     * Process all enabled reminders in chunks (including those without next_charge_date)
     */
    public function processAllEnabledInChunks(int $chunkSize, callable $callback): void;

    /**
     * Get processing statistics
     */
    public function getProcessingStats(): array;

    /**
     * Enable reminder for user
     */
    public function enableForUser(User $user): PaymentReminder;

    /**
     * Disable reminder for user
     */
    public function disableForUser(User $user): bool;

    /**
     * Toggle reminder status for user
     */
    public function toggleForUser(User $user): PaymentReminder;
}
