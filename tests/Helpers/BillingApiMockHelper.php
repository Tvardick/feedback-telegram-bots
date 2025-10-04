<?php

namespace Tests\Helpers;

use App\Services\BillingApiFacade;
use Mockery;

/**
 * Helper class for mocking Billing API responses in tests
 */
class BillingApiMockHelper
{
    /**
     * Create a mock BillingApiFacade with standard responses
     */
    public static function createMock(): BillingApiFacade
    {
        return Mockery::mock(BillingApiFacade::class);
    }

    /**
     * Mock successful tariff data response
     */
    public static function mockTariffData(
        BillingApiFacade $mock, 
        string $chatId, 
        array $overrides = []
    ): void {
        $defaultTariff = [
            'tariff_name' => 'УЛЬТРА',
            'tariff_value' => '270.00'
        ];

        $defaultTariffDate = [
            'tariff_date' => '2025-09-15'
        ];

        $defaultAdditionalService = [
            'tariff_name' => 'null',
            'tariff_value' => null
        ];

        $mock->shouldReceive('getTariffInfo')
            ->with($chatId)
            ->andReturn(array_merge($defaultTariff, $overrides['tariff'] ?? []));

        $mock->shouldReceive('getTariffDate')
            ->with($chatId)
            ->andReturn(array_merge($defaultTariffDate, $overrides['tariff_date'] ?? []));

        $mock->shouldReceive('getAdditionalServiceTariff')
            ->with($chatId)
            ->andReturn(array_merge($defaultAdditionalService, $overrides['additional_service'] ?? []));
    }

    /**
     * Mock tariff data with additional service
     */
    public static function mockTariffDataWithAdditionalService(
        BillingApiFacade $mock,
        string $chatId
    ): void {
        self::mockTariffData($mock, $chatId, [
            'tariff' => [
                'tariff_name' => 'МАКСИМУМ',
                'tariff_value' => '340.00'
            ],
            'additional_service' => [
                'tariff_name' => 'Цифрове ТВ Преміум',
                'tariff_value' => '60.00'
            ]
        ]);
    }

    /**
     * Mock balance response
     */
    public static function mockBalance(
        BillingApiFacade $mock,
        string $chatId,
        float $balance
    ): void {
        $mock->shouldReceive('getUserBalance')
            ->with($chatId)
            ->andReturn(['balance' => $balance]);
    }

    /**
     * Mock balance with error
     */
    public static function mockBalanceError(
        BillingApiFacade $mock,
        string $chatId,
        string $error = 'Authentication required'
    ): void {
        $mock->shouldReceive('getUserBalance')
            ->with($chatId)
            ->andReturn(['error' => $error]);
    }

    /**
     * Mock API errors for all methods
     */
    public static function mockApiErrors(
        BillingApiFacade $mock,
        string $chatId,
        string $errorMessage = 'API connection failed'
    ): void {
        $exception = new \Exception($errorMessage);

        $mock->shouldReceive('getTariffInfo')
            ->with($chatId)
            ->andThrow($exception);

        $mock->shouldReceive('getTariffDate')
            ->with($chatId)
            ->andThrow($exception);

        $mock->shouldReceive('getAdditionalServiceTariff')
            ->with($chatId)
            ->andThrow($exception);

        $mock->shouldReceive('getUserBalance')
            ->with($chatId)
            ->andThrow($exception);
    }

    /**
     * Create realistic test data variations
     */
    public static function getTestTariffVariations(): array
    {
        return [
            'basic_internet' => [
                'tariff' => ['tariff_name' => 'СТАРТ', 'tariff_value' => '190.00'],
                'additional_service' => ['tariff_name' => 'null', 'tariff_value' => null],
                'expected_total' => 190.00
            ],
            'premium_with_tv' => [
                'tariff' => ['tariff_name' => 'МАКСИМУМ', 'tariff_value' => '340.00'],
                'additional_service' => ['tariff_name' => 'Цифрове ТВ Преміум', 'tariff_value' => '60.00'],
                'expected_total' => 400.00
            ],
            'ultra_with_sms' => [
                'tariff' => ['tariff_name' => 'УЛЬТРА', 'tariff_value' => '270.00'],
                'additional_service' => ['tariff_name' => 'SMS сповіщення', 'tariff_value' => '5.00'],
                'expected_total' => 275.00
            ]
        ];
    }

    /**
     * Create test balance scenarios
     */
    public static function getBalanceScenarios(): array
    {
        return [
            'sufficient_balance' => ['balance' => 500.00, 'monthly_cost' => 270.00, 'sufficient' => true],
            'insufficient_balance' => ['balance' => 100.00, 'monthly_cost' => 270.00, 'sufficient' => false],
            'exact_balance' => ['balance' => 270.00, 'monthly_cost' => 270.00, 'sufficient' => true],
            'very_low_balance' => ['balance' => 10.50, 'monthly_cost' => 270.00, 'sufficient' => false],
            'zero_balance' => ['balance' => 0.00, 'monthly_cost' => 270.00, 'sufficient' => false],
        ];
    }
}