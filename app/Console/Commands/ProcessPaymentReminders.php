<?php

namespace App\Console\Commands;

use App\Jobs\SendPaymentReminderJob;
use App\Repositories\Contracts\PaymentReminderRepositoryInterface;
use App\Services\BillingApiFacade;
use App\Services\PaymentReminderDataCollector;
use App\Services\PaymentReminderLogicService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProcessPaymentReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reminders:process 
                          {--chunk=100 : Number of users to process at once}
                          {--dry-run : Run without sending notifications}
                          {--force-update : Force update billing data for all users}
                          {--stats : Show processing statistics}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Process payment reminders and send notifications to users with insufficient balance';

    public function __construct(
        private PaymentReminderDataCollector $dataCollector,
        private PaymentReminderLogicService $logicService,
        private BillingApiFacade $billingApi,
        private PaymentReminderRepositoryInterface $paymentReminderRepository
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $startTime = microtime(true);
        $chunkSize = (int) $this->option('chunk');
        $isDryRun = $this->option('dry-run');
        $forceUpdate = $this->option('force-update');
        $showStats = $this->option('stats');

        $this->info('🔄 Starting payment reminders processing');
        $this->line("📊 Chunk size: {$chunkSize}");
        $this->line('🧪 Dry run: '.($isDryRun ? 'Yes' : 'No'));

        if ($showStats) {
            $this->displayStatistics();
        }

        $stats = [
            'processed' => 0,
            'data_updated' => 0,
            'reminders_sent' => 0,
            'errors' => 0,
            'insufficient_funds' => 0,
        ];

        try {
            // Обробляємо користувачів порціями
            if ($forceUpdate) {
                // При force-update обробляємо всіх enabled користувачів
                $this->paymentReminderRepository->processAllEnabledInChunks($chunkSize, function ($reminders) use ($isDryRun, $forceUpdate, &$stats) {
                    $this->processRemindersChunk($reminders, $isDryRun, $forceUpdate, $stats);
                });
            } else {
                // При звичайній обробці - тільки тих, хто має next_charge_date
                $this->paymentReminderRepository->processInChunks($chunkSize, function ($reminders) use ($isDryRun, $forceUpdate, &$stats) {
                    $this->processRemindersChunk($reminders, $isDryRun, $forceUpdate, $stats);
                });
            }

            $processingTime = round(microtime(true) - $startTime, 2);

            $this->displayResults($stats, $processingTime, $isDryRun);

            return self::SUCCESS;

        } catch (\Exception $e) {
            $this->error("❌ Fatal error during processing: {$e->getMessage()}");
            Log::error('Fatal error in payment reminders processing', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return self::FAILURE;
        }
    }

    /**
     * Process a chunk of reminders
     */
    private function processRemindersChunk($reminders, bool $isDryRun, bool $forceUpdate, array &$stats): void
    {
        foreach ($reminders as $reminder) {
            $stats['processed']++;

            try {
                // 1. Перевіряємо чи треба оновити біллінгові дані
                if ($forceUpdate || $this->logicService->shouldUpdateBillingData($reminder)) {
                    $this->dataCollector->updateUserBillingData($reminder);
                    $reminder->refresh();
                    $stats['data_updated']++;

                    if (! $isDryRun) {
                        $this->line("🔄 Updated billing data for user {$reminder->user->telegram_chat_id}");
                    }
                }

                // 2. Перевіряємо чи потрібно надіслати нагадування
                $reminderType = $this->logicService->shouldSendReminder($reminder);

                if ($reminderType) {
                    // Отримуємо баланс користувача
                    $balance = $this->getUserBalance($reminder->user->telegram_chat_id);

                    // Перевіряємо чи недостатньо коштів
                    if ($this->logicService->hasInsufficientFunds($balance, $reminder->total_monthly_cost)) {
                        $stats['insufficient_funds']++;

                        if (! $isDryRun) {
                            // Відправляємо нагадування через Job
                            SendPaymentReminderJob::dispatch($reminder, $balance, $reminderType);
                            $stats['reminders_sent']++;

                            $this->info("📤 Reminder sent to user {$reminder->user->telegram_chat_id} ({$reminderType})");
                        } else {
                            $this->line("🧪 Would send {$reminderType} reminder to user {$reminder->user->telegram_chat_id}");
                        }
                    }
                }

            } catch (\Exception $e) {
                $stats['errors']++;
                $this->error("❌ Failed processing reminder for user {$reminder->user->telegram_chat_id}: {$e->getMessage()}");

                Log::error('Error processing payment reminder', [
                    'reminder_id' => $reminder->id,
                    'user_id' => $reminder->user->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Get user balance with error handling
     */
    private function getUserBalance(string $telegramChatId): array
    {
        try {
            return $this->billingApi->getUserBalance($telegramChatId);
        } catch (\Exception $e) {
            Log::warning('Failed to get user balance for reminder', [
                'telegram_chat_id' => $telegramChatId,
                'error' => $e->getMessage(),
            ]);

            return ['error' => 'Unable to fetch balance'];
        }
    }

    /**
     * Display processing statistics
     */
    private function displayStatistics(): void
    {
        $stats = $this->paymentReminderRepository->getProcessingStats();

        $this->line('');
        $this->line('📊 <comment>Current Statistics:</comment>');
        $this->line("   Enabled reminders: {$stats['total_enabled']}");
        $this->line("   Need processing: {$stats['need_processing']}");
        $this->line("   Outdated data: {$stats['outdated_billing_data']}");
        $this->line("   3-day reminders due: {$stats['three_day_reminders']}");
        $this->line("   1-day reminders due: {$stats['one_day_reminders']}");
        $this->line('');
    }

    /**
     * Display final results
     */
    private function displayResults(array $stats, float $processingTime, bool $isDryRun): void
    {
        $this->line('');
        $this->line('✅ <info>Processing completed!</info>');
        $this->line('');
        $this->line('📊 <comment>Results:</comment>');
        $this->line("   Processed reminders: {$stats['processed']}");
        $this->line("   Billing data updated: {$stats['data_updated']}");
        $this->line("   Users with insufficient funds: {$stats['insufficient_funds']}");

        if ($isDryRun) {
            $this->line("   Would send reminders: {$stats['insufficient_funds']}");
        } else {
            $this->line("   Reminders sent: {$stats['reminders_sent']}");
        }

        $this->line("   Errors: {$stats['errors']}");
        $this->line("   Processing time: {$processingTime}s");

        if ($stats['processed'] > 0) {
            $avgTime = round(($processingTime / $stats['processed']) * 1000, 2);
            $this->line("   Avg time per user: {$avgTime}ms");
        }

        Log::info('Payment reminders processing completed', array_merge($stats, [
            'processing_time' => $processingTime,
            'dry_run' => $isDryRun,
        ]));
    }
}
