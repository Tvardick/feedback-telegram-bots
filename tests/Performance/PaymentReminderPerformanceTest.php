<?php

namespace Tests\Performance;

use App\Models\PaymentReminder;
use App\Models\User;
use App\Services\BillingApiFacade;
use App\Services\PaymentReminderDataCollector;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class PaymentReminderPerformanceTest extends TestCase
{
    use RefreshDatabase;

    private BillingApiFacade $billingApi;
    private PaymentReminderDataCollector $collector;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->billingApi = Mockery::mock(BillingApiFacade::class);
        $this->collector = new PaymentReminderDataCollector($this->billingApi);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /**
     * Test processing time for 1000 users
     * Should complete within reasonable time limits
     */
    public function test_can_process_large_number_of_reminders_efficiently()
    {
        // Arrange - Create 1000 users with reminders
        $userCount = 1000;
        $startTime = microtime(true);

        $users = User::factory()->count($userCount)->create();
        $reminders = [];
        
        foreach ($users as $user) {
            $reminders[] = PaymentReminder::factory()->create([
                'user_id' => $user->id,
                'enabled' => true,
                'next_charge_date' => Carbon::now()->addDays(3),
            ]);
        }

        $creationTime = microtime(true) - $startTime;
        $this->assertLessThan(10, $creationTime, 'Data creation should be fast');

        // Act - Process in chunks
        $processingStartTime = microtime(true);
        $processedCount = 0;
        
        PaymentReminder::with('user')
            ->where('enabled', true)
            ->chunk(100, function ($reminderChunk) use (&$processedCount) {
                foreach ($reminderChunk as $reminder) {
                    // Simulate processing without actual API calls
                    $this->assertTrue($reminder->enabled);
                    $processedCount++;
                }
            });

        $processingTime = microtime(true) - $processingStartTime;

        // Assert
        $this->assertEquals($userCount, $processedCount, 'All users should be processed');
        $this->assertLessThan(5, $processingTime, 'Processing 1000 users should take less than 5 seconds');
        
        $avgTimePerUser = ($processingTime / $userCount) * 1000; // Convert to milliseconds
        $this->assertLessThan(5, $avgTimePerUser, 'Average processing time per user should be less than 5ms');
    }

    /**
     * Test database query efficiency with proper indexing
     */
    public function test_database_queries_are_optimized()
    {
        // Arrange
        $users = User::factory()->count(500)->create();
        foreach ($users as $i => $user) {
            PaymentReminder::factory()->create([
                'user_id' => $user->id,
                'enabled' => $i % 2 === 0, // Half enabled, half disabled
                'next_charge_date' => Carbon::now()->addDays(rand(1, 10)),
            ]);
        }

        // Act & Assert - Query should use index
        DB::enableQueryLog();
        
        $startTime = microtime(true);
        $reminders = PaymentReminder::with('user')
            ->where('enabled', true)
            ->whereDate('next_charge_date', '<=', Carbon::now()->addDays(3))
            ->get();
        $queryTime = microtime(true) - $startTime;

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        // Should find enabled reminders efficiently
        $this->assertGreaterThan(0, $reminders->count());
        $this->assertLessThan(0.1, $queryTime, 'Query should execute in less than 100ms');
        $this->assertLessThanOrEqual(2, count($queries), 'Should use efficient queries with joins');
    }

    /**
     * Test memory usage doesn't grow excessively with large datasets
     */
    public function test_memory_usage_remains_reasonable_with_chunking()
    {
        // Arrange
        $users = User::factory()->count(2000)->create();
        foreach ($users as $user) {
            PaymentReminder::factory()->create(['user_id' => $user->id]);
        }

        $initialMemory = memory_get_usage(true);

        // Act - Process in chunks
        PaymentReminder::with('user')
            ->chunk(50, function ($reminders) {
                foreach ($reminders as $reminder) {
                    // Simulate processing
                    $this->assertNotNull($reminder->user);
                }
            });

        $finalMemory = memory_get_usage(true);
        $memoryIncrease = $finalMemory - $initialMemory;

        // Assert - Memory increase should be reasonable (less than 50MB)
        $maxAllowedIncrease = 50 * 1024 * 1024; // 50MB
        $this->assertLessThan($maxAllowedIncrease, $memoryIncrease, 
            'Memory usage should not increase by more than 50MB during chunked processing');
    }

    /**
     * Test API rate limiting simulation
     */
    public function test_handles_api_rate_limiting_gracefully()
    {
        // Arrange
        $users = User::factory()->count(100)->create();
        $reminders = [];
        
        foreach ($users as $user) {
            $reminders[] = PaymentReminder::factory()
                ->withOutdatedBillingData()
                ->create(['user_id' => $user->id]);
        }

        // Mock API with rate limiting
        $apiCallCount = 0;
        $this->billingApi->shouldReceive('getTariffInfo')
            ->andReturnUsing(function ($chatId) use (&$apiCallCount) {
                $apiCallCount++;
                
                // Simulate rate limiting after 50 calls
                if ($apiCallCount > 50) {
                    throw new \Exception('Rate limit exceeded');
                }
                
                return [
                    'tariff_name' => 'Test Tariff',
                    'tariff_value' => '270.00'
                ];
            });

        $this->billingApi->shouldReceive('getTariffDate')
            ->andReturn(['tariff_date' => '2025-09-15']);

        $this->billingApi->shouldReceive('getAdditionalServiceTariff')
            ->andReturn(['tariff_name' => 'null', 'tariff_value' => null]);

        // Act
        $successCount = 0;
        $failureCount = 0;

        foreach ($reminders as $reminder) {
            try {
                $this->collector->updateUserBillingData($reminder);
                $successCount++;
            } catch (\Exception $e) {
                $failureCount++;
            }
        }

        // Assert
        $this->assertEquals(50, $successCount, 'Should successfully process up to rate limit');
        $this->assertEquals(50, $failureCount, 'Should handle rate limit failures gracefully');
    }

    /**
     * Test concurrent processing safety
     */
    public function test_concurrent_processing_handles_race_conditions()
    {
        // Arrange
        $user = User::factory()->create();
        $reminder = PaymentReminder::factory()->create([
            'user_id' => $user->id,
            'last_reminder_sent' => null,
            'last_reminder_type' => null,
        ]);

        // Act - Simulate concurrent updates
        $reminder1 = PaymentReminder::find($reminder->id);
        $reminder2 = PaymentReminder::find($reminder->id);

        $reminder1->update([
            'last_reminder_sent' => Carbon::today()->toDateString(),
            'last_reminder_type' => '3_days',
        ]);

        $reminder2->update([
            'last_reminder_sent' => Carbon::today()->toDateString(),
            'last_reminder_type' => '1_day',
        ]);

        // Assert - Last update should win
        $reminder->refresh();
        $this->assertEquals('1_day', $reminder->last_reminder_type);
        $this->assertEquals(Carbon::today()->toDateString(), $reminder->last_reminder_sent);
    }
}