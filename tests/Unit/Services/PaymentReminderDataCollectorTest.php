<?php

namespace Tests\Unit\Services;

use App\Models\PaymentReminder;
use App\Models\User;
use App\Services\BillingApiFacade;
use App\Services\PaymentReminderDataCollector;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class PaymentReminderDataCollectorTest extends TestCase
{
    use RefreshDatabase;

    private PaymentReminderDataCollector $collector;
    private BillingApiFacade $billingApi;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->billingApi = Mockery::mock(BillingApiFacade::class);
        $paymentReminderRepository = Mockery::mock(\App\Repositories\Contracts\PaymentReminderRepositoryInterface::class);
        $this->collector = new PaymentReminderDataCollector($this->billingApi, $paymentReminderRepository);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_updates_user_billing_data_successfully()
    {
        // Arrange
        $user = User::factory()->create(['telegram_chat_id' => '123456789']);
        $reminder = PaymentReminder::factory()->create(['user_id' => $user->id]);

        $mockTariffData = [
            'tariff_name' => 'УЛЬТРА',
            'tariff_value' => '270.00',
            'tariff_date' => '2025-09-15'
        ];

        $mockAdditionalServiceData = [
            'tariff_name' => 'null',
            'tariff_value' => null
        ];

        $this->billingApi->shouldReceive('getTariffInfo')
            ->once()
            ->with('123456789')
            ->andReturn($mockTariffData);

        $this->billingApi->shouldReceive('getAdditionalServiceTariff')
            ->once()
            ->with('123456789')
            ->andReturn($mockAdditionalServiceData);

        // Act
        $this->collector->updateUserBillingData($reminder);

        // Assert
        $reminder->refresh();
        $this->assertEquals('УЛЬТРА', $reminder->internet_tariff_name);
        $this->assertEquals(270.00, $reminder->internet_tariff_cost);
        $this->assertNull($reminder->additional_tariff_name);
        $this->assertNull($reminder->additional_tariff_cost);
        $this->assertEquals(270.00, $reminder->total_monthly_cost);
        $this->assertEquals('2025-09-15', $reminder->next_charge_date->format('Y-m-d'));
        $this->assertNotNull($reminder->billing_data_updated_at);
    }

    public function test_updates_user_billing_data_with_additional_service()
    {
        // Arrange
        $user = User::factory()->create(['telegram_chat_id' => '123456789']);
        $reminder = PaymentReminder::factory()->create(['user_id' => $user->id]);

        $mockTariffData = [
            'tariff_name' => 'МАКСИМУМ',
            'tariff_value' => '340.00',
            'tariff_date' => '2025-09-20'
        ];

        $mockAdditionalServiceData = [
            'tariff_name' => 'Цифрове ТВ Преміум',
            'tariff_value' => '60.00'
        ];

        $this->billingApi->shouldReceive('getTariffInfo')
            ->once()
            ->with('123456789')
            ->andReturn($mockTariffData);

        $this->billingApi->shouldReceive('getAdditionalServiceTariff')
            ->once()
            ->with('123456789')
            ->andReturn($mockAdditionalServiceData);

        // Act
        $this->collector->updateUserBillingData($reminder);

        // Assert
        $reminder->refresh();
        $this->assertEquals('МАКСИМУМ', $reminder->internet_tariff_name);
        $this->assertEquals(340.00, $reminder->internet_tariff_cost);
        $this->assertEquals('Цифрове ТВ Преміум', $reminder->additional_tariff_name);
        $this->assertEquals(60.00, $reminder->additional_tariff_cost);
        $this->assertEquals(400.00, $reminder->total_monthly_cost);
        $this->assertEquals('2025-09-20', $reminder->next_charge_date->format('Y-m-d'));
    }

    public function test_handles_billing_api_errors_gracefully()
    {
        // Arrange
        $user = User::factory()->create(['telegram_chat_id' => '123456789']);
        $reminder = PaymentReminder::factory()->create(['user_id' => $user->id]);
        $originalTotalCost = $reminder->total_monthly_cost;

        $this->billingApi->shouldReceive('getTariffInfo')
            ->once()
            ->with('123456789')
            ->andThrow(new \Exception('API Connection failed'));

        // Act
        $this->collector->updateUserBillingData($reminder);

        // Assert - Data should remain unchanged
        $reminder->refresh();
        $this->assertEquals($originalTotalCost, $reminder->total_monthly_cost);
        // billing_data_updated_at should not be updated on failure
    }

    public function test_handles_invalid_api_response_data()
    {
        // Arrange
        $user = User::factory()->create(['telegram_chat_id' => '123456789']);
        $reminder = PaymentReminder::factory()->create(['user_id' => $user->id]);

        $mockTariffData = [
            'tariff_name' => null, // Invalid data
            'tariff_value' => 'invalid_number',
            'tariff_date' => 'invalid_date'
        ];

        $mockAdditionalServiceData = [
            'tariff_name' => 'null',
            'tariff_value' => null
        ];

        $this->billingApi->shouldReceive('getTariffInfo')
            ->once()
            ->andReturn($mockTariffData);


        $this->billingApi->shouldReceive('getAdditionalServiceTariff')
            ->once()
            ->andReturn($mockAdditionalServiceData);

        // Act & Assert - Should not throw exception
        $this->collector->updateUserBillingData($reminder);
        $this->assertTrue(true); // Test passes if no exception thrown
    }

    public function test_calculates_total_cost_correctly_for_multiple_services()
    {
        // Arrange
        $user = User::factory()->create(['telegram_chat_id' => '123456789']);
        $reminder = PaymentReminder::factory()->create(['user_id' => $user->id]);

        $mockTariffData = [
            'tariff_name' => 'ПРЕМІУМ',
            'tariff_value' => '340',
            'tariff_date' => '2025-09-25'
        ];

        $mockAdditionalServiceData = [
            'tariff_name' => 'SMS сповіщення',
            'tariff_value' => '5'
        ];

        $this->billingApi->shouldReceive('getTariffInfo')
            ->once()
            ->andReturn($mockTariffData);


        $this->billingApi->shouldReceive('getAdditionalServiceTariff')
            ->once()
            ->andReturn($mockAdditionalServiceData);

        // Act
        $this->collector->updateUserBillingData($reminder);

        // Assert
        $reminder->refresh();
        $this->assertEquals(340.00, $reminder->internet_tariff_cost);
        $this->assertEquals(5.00, $reminder->additional_tariff_cost);
        $this->assertEquals(345.00, $reminder->total_monthly_cost);
    }
}