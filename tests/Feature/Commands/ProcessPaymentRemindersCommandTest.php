<?php

namespace Tests\Feature\Commands;

use App\Jobs\SendPaymentReminderJob;
use App\Models\PaymentReminder;
use App\Models\User;
use App\Services\BillingApiFacade;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Tests\TestCase;

class ProcessPaymentRemindersCommandTest extends TestCase
{
    use RefreshDatabase;

    private BillingApiFacade $billingApi;

    protected function setUp(): void
    {
        parent::setUp();
        
        Queue::fake();
        $this->billingApi = Mockery::mock(BillingApiFacade::class);
        $this->app->instance(BillingApiFacade::class, $this->billingApi);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_command_processes_enabled_reminders_only()
    {
        // Arrange
        Carbon::setTestNow(Carbon::parse('2025-09-12 10:00:00'));
        
        $enabledUser = User::factory()->create();
        $disabledUser = User::factory()->create();
        
        $enabledReminder = PaymentReminder::factory()
            ->needsThreeDayNotification()
            ->create(['user_id' => $enabledUser->id, 'enabled' => true]);
            
        $disabledReminder = PaymentReminder::factory()
            ->needsThreeDayNotification()
            ->create(['user_id' => $disabledUser->id, 'enabled' => false]);

        $this->mockSufficientBalance($enabledUser, 100.00); // Insufficient
        $this->mockSufficientBalance($disabledUser, 100.00); // Insufficient

        // Act
        $this->artisan('reminders:process --chunk=100')
            ->expectsOutput('🔄 Starting payment reminders processing')
            ->assertExitCode(0);

        // Assert
        Queue::assertPushed(SendPaymentReminderJob::class, 1); // Only enabled reminder processed
        Queue::assertPushed(SendPaymentReminderJob::class, function ($job) use ($enabledReminder) {
            return $job->reminder->id === $enabledReminder->id;
        });
    }

    public function test_command_sends_reminders_for_insufficient_balance_only()
    {
        // Arrange
        Carbon::setTestNow(Carbon::parse('2025-09-12 10:00:00'));
        
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        
        $reminder1 = PaymentReminder::factory()
            ->needsThreeDayNotification()
            ->create([
                'user_id' => $user1->id,
                'total_monthly_cost' => 270.00
            ]);
            
        $reminder2 = PaymentReminder::factory()
            ->needsThreeDayNotification()
            ->create([
                'user_id' => $user2->id,
                'total_monthly_cost' => 270.00
            ]);

        $this->mockSufficientBalance($user1, 100.00); // Insufficient
        $this->mockSufficientBalance($user2, 300.00); // Sufficient

        // Act
        $this->artisan('reminders:process')
            ->assertExitCode(0);

        // Assert
        Queue::assertPushed(SendPaymentReminderJob::class, 1); // Only user1
        Queue::assertPushed(SendPaymentReminderJob::class, function ($job) use ($reminder1) {
            return $job->reminder->id === $reminder1->id;
        });
    }

    public function test_command_respects_dry_run_option()
    {
        // Arrange
        Carbon::setTestNow(Carbon::parse('2025-09-12 10:00:00'));
        
        $user = User::factory()->create();
        $reminder = PaymentReminder::factory()
            ->needsThreeDayNotification()
            ->create([
                'user_id' => $user->id,
                'total_monthly_cost' => 270.00
            ]);

        $this->mockSufficientBalance($user, 100.00); // Insufficient

        // Act
        $this->artisan('reminders:process --dry-run')
            ->expectsOutput("Would send reminder to user {$user->telegram_chat_id}")
            ->assertExitCode(0);

        // Assert
        Queue::assertNothingPushed();
    }

    public function test_command_updates_outdated_billing_data()
    {
        // Arrange
        Carbon::setTestNow(Carbon::parse('2025-09-12 10:00:00'));
        
        $user = User::factory()->create(['telegram_chat_id' => '123456789']);
        $reminder = PaymentReminder::factory()
            ->withOutdatedBillingData()
            ->needsThreeDayNotification()
            ->create(['user_id' => $user->id]);

        $this->mockBillingApiForDataUpdate($user);
        $this->mockSufficientBalance($user, 300.00); // Sufficient - no reminder

        // Act
        $this->artisan('reminders:process')
            ->assertExitCode(0);

        // Assert - Billing data should be updated
        $reminder->refresh();
        $this->assertNotNull($reminder->billing_data_updated_at);
        $this->assertTrue($reminder->billing_data_updated_at->isAfter(Carbon::now()->subMinute()));
    }

    public function test_command_processes_users_in_chunks()
    {
        // Arrange
        Carbon::setTestNow(Carbon::parse('2025-09-12 10:00:00'));
        
        // Create 5 users that need reminders
        $users = User::factory()->count(5)->create();
        foreach ($users as $user) {
            PaymentReminder::factory()
                ->needsThreeDayNotification()
                ->create([
                    'user_id' => $user->id,
                    'total_monthly_cost' => 270.00
                ]);
            $this->mockSufficientBalance($user, 100.00); // All insufficient
        }

        // Act - Process in chunks of 2
        $this->artisan('reminders:process --chunk=2')
            ->assertExitCode(0);

        // Assert - All 5 reminders should be processed
        Queue::assertPushed(SendPaymentReminderJob::class, 5);
    }

    public function test_command_handles_billing_api_failures_gracefully()
    {
        // Arrange
        Carbon::setTestNow(Carbon::parse('2025-09-12 10:00:00'));
        
        $user1 = User::factory()->create(['telegram_chat_id' => '123456789']);
        $user2 = User::factory()->create(['telegram_chat_id' => '987654321']);
        
        $reminder1 = PaymentReminder::factory()
            ->withOutdatedBillingData()
            ->needsThreeDayNotification()
            ->create(['user_id' => $user1->id]);
            
        $reminder2 = PaymentReminder::factory()
            ->needsThreeDayNotification()
            ->create(['user_id' => $user2->id]);

        // Mock API failure for user1
        $this->billingApi->shouldReceive('getTariffInfo')
            ->with('123456789')
            ->andThrow(new \Exception('API Error'));

        $this->mockSufficientBalance($user2, 100.00); // user2 should still work

        // Act
        $this->artisan('reminders:process')
            ->expectsOutput("Failed processing reminder for user 123456789: API Error")
            ->assertExitCode(0);

        // Assert - user2 should still be processed despite user1 failure
        Queue::assertPushed(SendPaymentReminderJob::class, 1);
    }

    private function mockSufficientBalance(User $user, float $balance): void
    {
        $this->billingApi->shouldReceive('getUserBalance')
            ->with($user->telegram_chat_id)
            ->andReturn(['balance' => $balance]);
    }

    private function mockBillingApiForDataUpdate(User $user): void
    {
        $this->billingApi->shouldReceive('getTariffInfo')
            ->with($user->telegram_chat_id)
            ->andReturn([
                'tariff_name' => 'УЛЬТРА',
                'tariff_value' => '270.00'
            ]);

        $this->billingApi->shouldReceive('getTariffDate')
            ->with($user->telegram_chat_id)
            ->andReturn([
                'tariff_date' => '2025-09-15'
            ]);

        $this->billingApi->shouldReceive('getAdditionalServiceTariff')
            ->with($user->telegram_chat_id)
            ->andReturn([
                'tariff_name' => 'null',
                'tariff_value' => null
            ]);
    }
}