<?php

namespace Tests\Unit\Services;

use App\Contracts\BillingApiServiceInterface;
use App\Services\BillingApiFacade;
use App\Services\BillingCacheManager;
use App\Services\BillingMetricsCollector;
use App\Services\BillingRateLimiter;
use App\Services\BillingRequestValidator;
use Mockery;
use Tests\TestCase;

class BillingApiFacadeTest extends TestCase
{
    private BillingApiFacade $billingFacade;

    private BillingApiServiceInterface $billingApi;

    private BillingRequestValidator $requestValidator;

    private BillingRateLimiter $rateLimiter;

    private BillingCacheManager $cacheManager;

    private BillingMetricsCollector $metricsCollector;

    protected function setUp(): void
    {
        parent::setUp();

        $this->billingApi = Mockery::mock(BillingApiServiceInterface::class);
        $this->requestValidator = Mockery::mock(BillingRequestValidator::class);
        $this->rateLimiter = Mockery::mock(BillingRateLimiter::class);
        $this->cacheManager = Mockery::mock(BillingCacheManager::class);
        $this->metricsCollector = Mockery::mock(BillingMetricsCollector::class);

        $this->billingFacade = new BillingApiFacade(
            $this->billingApi,
            $this->requestValidator,
            $this->rateLimiter,
            $this->cacheManager,
            $this->metricsCollector
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_get_additional_service_tariff_returns_cached_result()
    {
        // Arrange
        $chatId = '123456789';
        $cachedResult = [
            'tariff_name' => 'Premium TV',
            'tariff_value' => '150.00',
        ];

        $this->requestValidator->shouldReceive('validateChatId')->with($chatId)->once();
        $this->cacheManager->shouldReceive('getAdditionalServiceTariff')->with($chatId)->once()->andReturn($cachedResult);
        $this->metricsCollector->shouldReceive('recordCacheHit')->with('additional_service_tariff')->once();

        // Act
        $result = $this->billingFacade->getAdditionalServiceTariff($chatId);

        // Assert
        $this->assertEquals($cachedResult, $result);
    }

    public function test_get_additional_service_tariff_calls_api_when_no_cache()
    {
        // Arrange
        $chatId = '123456789';
        $apiResult = [
            'tariff_name' => 'Basic TV',
            'tariff_value' => '99.00',
        ];

        $this->requestValidator->shouldReceive('validateChatId')->with($chatId)->once();
        $this->cacheManager->shouldReceive('getAdditionalServiceTariff')->with($chatId)->once()->andReturn(null);
        $this->rateLimiter->shouldReceive('checkGeneralRateLimit')->with($chatId)->once();
        $this->billingApi->shouldReceive('getTariffAdditionalService')->with($chatId)->once()->andReturn($apiResult);
        $this->cacheManager->shouldReceive('storeAdditionalServiceTariff')->with($chatId, $apiResult)->once();
        $this->metricsCollector->shouldReceive('recordApiCall')->with('additional_service_tariff', Mockery::any(), true)->once();

        // Act
        $result = $this->billingFacade->getAdditionalServiceTariff($chatId);

        // Assert
        $this->assertEquals($apiResult, $result);
    }

    public function test_get_additional_service_tariff_handles_api_error()
    {
        // Arrange
        $chatId = '123456789';
        $errorResult = [
            'error' => true,
            'message' => 'User not found',
            'code' => '503',
        ];

        $this->requestValidator->shouldReceive('validateChatId')->with($chatId)->once();
        $this->cacheManager->shouldReceive('getAdditionalServiceTariff')->with($chatId)->once()->andReturn(null);
        $this->rateLimiter->shouldReceive('checkGeneralRateLimit')->with($chatId)->once();
        $this->billingApi->shouldReceive('getTariffAdditionalService')->with($chatId)->once()->andReturn($errorResult);
        $this->cacheManager->shouldNotReceive('storeAdditionalServiceTariff');
        $this->metricsCollector->shouldReceive('recordApiCall')->with('additional_service_tariff', Mockery::any(), false)->once();

        // Act
        $result = $this->billingFacade->getAdditionalServiceTariff($chatId);

        // Assert
        $this->assertEquals($errorResult, $result);
        $this->assertTrue($result['error']);
    }

    public function test_get_additional_service_tariff_handles_exception()
    {
        // Arrange
        $chatId = '123456789';
        $exception = new \Exception('API connection failed');

        $this->requestValidator->shouldReceive('validateChatId')->with($chatId)->once();
        $this->cacheManager->shouldReceive('getAdditionalServiceTariff')->with($chatId)->once()->andReturn(null);
        $this->rateLimiter->shouldReceive('checkGeneralRateLimit')->with($chatId)->once();
        $this->billingApi->shouldReceive('getTariffAdditionalService')->with($chatId)->once()->andThrow($exception);
        $this->metricsCollector->shouldReceive('recordApiCall')->with('additional_service_tariff', Mockery::any(), false)->once();

        // Act
        $result = $this->billingFacade->getAdditionalServiceTariff($chatId);

        // Assert
        $this->assertTrue($result['error']);
        $this->assertEquals('Failed to get additional service tariff', $result['message']);
        $this->assertEquals('API connection failed', $result['details']);
    }

    public function test_get_additional_service_tariff_does_not_cache_errors()
    {
        // Arrange
        $chatId = '123456789';
        $errorResult = [
            'error' => true,
            'message' => 'Service unavailable',
        ];

        $this->requestValidator->shouldReceive('validateChatId')->with($chatId)->once();
        $this->cacheManager->shouldReceive('getAdditionalServiceTariff')->with($chatId)->once()->andReturn(null);
        $this->rateLimiter->shouldReceive('checkGeneralRateLimit')->with($chatId)->once();
        $this->billingApi->shouldReceive('getTariffAdditionalService')->with($chatId)->once()->andReturn($errorResult);
        $this->cacheManager->shouldNotReceive('storeAdditionalServiceTariff');
        $this->metricsCollector->shouldReceive('recordApiCall')->with('additional_service_tariff', Mockery::any(), false)->once();

        // Act
        $result = $this->billingFacade->getAdditionalServiceTariff($chatId);

        // Assert
        $this->assertEquals($errorResult, $result);
    }

    public function test_get_additional_service_tariff_validates_input()
    {
        // Arrange
        $chatId = 'invalid_chat_id';
        $validationException = new \InvalidArgumentException('Invalid chat ID format');

        $this->requestValidator->shouldReceive('validateChatId')->with($chatId)->once()->andThrow($validationException);
        $this->metricsCollector->shouldReceive('recordApiCall')->with('additional_service_tariff', Mockery::any(), false)->once();

        // Act
        $result = $this->billingFacade->getAdditionalServiceTariff($chatId);

        // Assert
        $this->assertTrue($result['error']);
        $this->assertEquals('Failed to get additional service tariff', $result['message']);
        $this->assertEquals('Invalid chat ID format', $result['details']);
    }
}