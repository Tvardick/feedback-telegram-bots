<?php

namespace App\Jobs;

use App\Models\PaymentReminder;
use App\Services\PaymentReminderNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendPaymentReminderJob implements ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60; // 1 minute between retries

    /**
     * Create a new job instance.
     */
    public function __construct(
        public PaymentReminder $reminder,
        public array $balanceData,
        public string $reminderType
    ) {
        $this->onQueue('reminders');
    }

    /**
     * Execute the job.
     */
    public function handle(PaymentReminderNotificationService $notificationService): void
    {
        try {
            Log::info('Processing payment reminder job', [
                'reminder_id' => $this->reminder->id,
                'user_id' => $this->reminder->user->id,
                'reminder_type' => $this->reminderType,
                'balance' => $this->balanceData['balance'] ?? 'unknown',
            ]);

            $notificationService->sendReminder($this->reminder, $this->balanceData, $this->reminderType);

        } catch (\Exception $e) {
            Log::error('Failed to send payment reminder in job', [
                'reminder_id' => $this->reminder->id,
                'user_id' => $this->reminder->user->id,
                'reminder_type' => $this->reminderType,
                'error' => $e->getMessage(),
                'attempt' => $this->attempts(),
            ]);

            throw $e; // Re-throw to trigger retry mechanism
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Payment reminder job failed permanently', [
            'reminder_id' => $this->reminder->id,
            'user_id' => $this->reminder->user->id,
            'reminder_type' => $this->reminderType,
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts(),
        ]);
    }
}
