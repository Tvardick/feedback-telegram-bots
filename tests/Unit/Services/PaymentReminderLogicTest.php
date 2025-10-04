<?php

namespace Tests\Unit\Services;

use App\Models\PaymentReminder;
use App\Services\PaymentReminderLogicService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class PaymentReminderLogicTest extends TestCase
{
    use RefreshDatabase;

    private PaymentReminderLogicService $logicService;

    protected function setUp(): void
    {
        parent::setUp();
        
        $paymentReminderRepository = Mockery::mock(\App\Repositories\Contracts\PaymentReminderRepositoryInterface::class);
        $this->logicService = new PaymentReminderLogicService($paymentReminderRepository);
    }


    public function test_should_send_three_day_reminder_when_charge_date_is_three_days_away()
    {
        // Arrange
        Carbon::setTestNow(Carbon::parse('2025-09-12 10:00:00'));
        
        $reminder = PaymentReminder::factory()->create([
            'next_charge_date' => Carbon::parse('2025-09-15'), // 3 days away
            'last_reminder_sent' => null,
            'last_reminder_type' => null,
        ]);

        // Act
        $result = $this->logicService->shouldSendReminder($reminder);

        // Assert
        $this->assertEquals('3_days', $result);
    }

    public function test_should_send_one_day_reminder_when_charge_date_is_one_day_away()
    {
        // Arrange
        Carbon::setTestNow(Carbon::parse('2025-09-14 10:00:00'));
        
        $reminder = PaymentReminder::factory()->create([
            'next_charge_date' => Carbon::parse('2025-09-15'), // 1 day away
            'last_reminder_sent' => Carbon::parse('2025-09-12')->toDateString(), // 3-day reminder sent
            'last_reminder_type' => '3_days',
        ]);

        // Act
        $result = $this->logicService->shouldSendReminder($reminder);

        // Assert
        $this->assertEquals('1_day', $result);
    }

    public function test_should_not_send_reminder_when_already_sent_today()
    {
        // Arrange
        Carbon::setTestNow(Carbon::parse('2025-09-12 10:00:00'));
        
        $reminder = PaymentReminder::factory()->create([
            'next_charge_date' => Carbon::parse('2025-09-15'), // 3 days away
            'last_reminder_sent' => Carbon::today()->toDateString(), // Already sent today
            'last_reminder_type' => '3_days',
        ]);

        // Act
        $result = $this->logicService->shouldSendReminder($reminder);

        // Assert
        $this->assertFalse($result);
    }

    public function test_should_not_send_reminder_when_charge_date_is_too_far()
    {
        // Arrange
        Carbon::setTestNow(Carbon::parse('2025-09-10 10:00:00'));
        
        $reminder = PaymentReminder::factory()->create([
            'next_charge_date' => Carbon::parse('2025-09-15'), // 5 days away
            'last_reminder_sent' => null,
            'last_reminder_type' => null,
        ]);

        // Act
        $result = $this->logicService->shouldSendReminder($reminder);

        // Assert
        $this->assertFalse($result);
    }

    public function test_should_not_send_reminder_when_charge_date_passed()
    {
        // Arrange
        Carbon::setTestNow(Carbon::parse('2025-09-16 10:00:00'));
        
        $reminder = PaymentReminder::factory()->create([
            'next_charge_date' => Carbon::parse('2025-09-15'), // Yesterday
            'last_reminder_sent' => null,
            'last_reminder_type' => null,
        ]);

        // Act
        $result = $this->logicService->shouldSendReminder($reminder);

        // Assert
        $this->assertFalse($result);
    }

    public function test_has_insufficient_funds_when_balance_less_than_cost()
    {
        // Arrange
        $balanceData = ['balance' => 200.50];
        $monthlyCost = 270.00;

        // Act
        $result = $this->logicService->hasInsufficientFunds($balanceData, $monthlyCost);

        // Assert
        $this->assertTrue($result);
    }

    public function test_has_sufficient_funds_when_balance_greater_than_cost()
    {
        // Arrange
        $balanceData = ['balance' => 300.50];
        $monthlyCost = 270.00;

        // Act
        $result = $this->logicService->hasInsufficientFunds($balanceData, $monthlyCost);

        // Assert
        $this->assertFalse($result);
    }

    public function test_has_sufficient_funds_when_balance_equals_cost()
    {
        // Arrange
        $balanceData = ['balance' => 270.00];
        $monthlyCost = 270.00;

        // Act
        $result = $this->logicService->hasInsufficientFunds($balanceData, $monthlyCost);

        // Assert
        $this->assertFalse($result);
    }

    public function test_handles_invalid_balance_data()
    {
        // Arrange
        $balanceData = ['error' => 'Authentication required'];
        $monthlyCost = 270.00;

        // Act
        $result = $this->logicService->hasInsufficientFunds($balanceData, $monthlyCost);

        // Assert - Should treat missing balance as insufficient funds
        $this->assertTrue($result);
    }

    public function test_should_update_billing_data_when_data_is_old()
    {
        // Arrange
        Carbon::setTestNow(Carbon::parse('2025-09-12 10:00:00'));
        
        $reminder = PaymentReminder::factory()->create([
            'billing_data_updated_at' => Carbon::parse('2025-09-10 10:00:00'), // 2 days old
        ]);

        // Act
        $result = $this->logicService->shouldUpdateBillingData($reminder);

        // Assert
        $this->assertTrue($result);
    }

    public function test_should_not_update_billing_data_when_data_is_recent()
    {
        // Arrange
        Carbon::setTestNow(Carbon::parse('2025-09-12 10:00:00'));
        
        $reminder = PaymentReminder::factory()->create([
            'billing_data_updated_at' => Carbon::parse('2025-09-12 08:00:00'), // 2 hours old
        ]);

        // Act
        $result = $this->logicService->shouldUpdateBillingData($reminder);

        // Assert
        $this->assertFalse($result);
    }

    public function test_should_update_billing_data_when_never_updated()
    {
        // Arrange
        $reminder = PaymentReminder::factory()->create([
            'billing_data_updated_at' => null,
        ]);

        // Act
        $result = $this->logicService->shouldUpdateBillingData($reminder);

        // Assert
        $this->assertTrue($result);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        Carbon::setTestNow(); // Reset Carbon
        parent::tearDown();
    }
}