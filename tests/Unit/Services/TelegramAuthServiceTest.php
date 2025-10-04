<?php

namespace Tests\Unit\Services;

use App\Repositories\Contracts\AuthTokenRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\BillingApiFacade;
use App\Services\TelegramAuthService;
use App\Services\TelegramAuthValidator;
use Mockery;
use Tests\TestCase;

class TelegramAuthServiceTest extends TestCase
{
    private TelegramAuthService $telegramAuthService;

    private UserRepositoryInterface $userRepository;

    private AuthTokenRepositoryInterface $authRepository;

    private BillingApiFacade $billingApi;

    private TelegramAuthValidator $authValidator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->userRepository = Mockery::mock(UserRepositoryInterface::class);
        $this->authRepository = Mockery::mock(AuthTokenRepositoryInterface::class);
        $this->billingApi = Mockery::mock(BillingApiFacade::class);
        $this->authValidator = Mockery::mock(TelegramAuthValidator::class);

        $this->telegramAuthService = new TelegramAuthService(
            $this->userRepository,
            $this->authRepository,
            $this->billingApi,
            $this->authValidator
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_get_user_account_info_returns_complete_data_with_additional_service_tariff()
    {
        // Arrange
        $chatId = '123456789';
        $expectedBalance = ['balance' => '100.00'];
        $expectedUserInfo = ['fio' => 'John Doe', 'dogovor' => '12345'];
        $expectedTariff = ['tariff_name' => 'Internet Basic', 'tariff_value' => '200.00'];
        $expectedAdditionalTariff = ['tariff_name' => 'Premium TV', 'tariff_value' => '150.00'];

        $this->billingApi->shouldReceive('getUserBalance')->with($chatId)->once()->andReturn($expectedBalance);
        $this->billingApi->shouldReceive('getUserInfo')->with($chatId)->once()->andReturn($expectedUserInfo);
        $this->billingApi->shouldReceive('getTariffInfo')->with($chatId)->once()->andReturn($expectedTariff);
        $this->billingApi->shouldReceive('getAdditionalServiceTariff')->with($chatId)->once()->andReturn($expectedAdditionalTariff);

        // Act
        $result = $this->telegramAuthService->getUserAccountInfo($chatId);

        // Assert
        $this->assertIsArray($result);
        $this->assertArrayHasKey('balance', $result);
        $this->assertArrayHasKey('user_info', $result);
        $this->assertArrayHasKey('tariff', $result);
        $this->assertArrayHasKey('additional_service_tariff', $result);

        $this->assertEquals($expectedBalance, $result['balance']);
        $this->assertEquals($expectedUserInfo, $result['user_info']);
        $this->assertEquals($expectedTariff, $result['tariff']);
        $this->assertEquals($expectedAdditionalTariff, $result['additional_service_tariff']);
    }

    public function test_get_user_account_info_handles_billing_api_errors()
    {
        // Arrange
        $chatId = '123456789';
        $errorResponse = ['error' => true, 'message' => 'API Error'];

        $this->billingApi->shouldReceive('getUserBalance')->with($chatId)->once()->andReturn($errorResponse);
        $this->billingApi->shouldReceive('getUserInfo')->with($chatId)->once()->andReturn($errorResponse);
        $this->billingApi->shouldReceive('getTariffInfo')->with($chatId)->once()->andReturn($errorResponse);
        $this->billingApi->shouldReceive('getAdditionalServiceTariff')->with($chatId)->once()->andReturn($errorResponse);

        // Act
        $result = $this->telegramAuthService->getUserAccountInfo($chatId);

        // Assert
        $this->assertIsArray($result);
        $this->assertArrayHasKey('balance', $result);
        $this->assertArrayHasKey('user_info', $result);
        $this->assertArrayHasKey('tariff', $result);
        $this->assertArrayHasKey('additional_service_tariff', $result);

        $this->assertEquals($errorResponse, $result['balance']);
        $this->assertEquals($errorResponse, $result['user_info']);
        $this->assertEquals($errorResponse, $result['tariff']);
        $this->assertEquals($errorResponse, $result['additional_service_tariff']);
    }

    public function test_get_user_account_info_handles_exception()
    {
        // Arrange
        $chatId = '123456789';
        $exception = new \Exception('Connection failed');

        $this->billingApi->shouldReceive('getUserBalance')->with($chatId)->once()->andThrow($exception);
        $this->billingApi->shouldNotReceive('getUserInfo');
        $this->billingApi->shouldNotReceive('getTariffInfo');
        $this->billingApi->shouldNotReceive('getAdditionalServiceTariff');

        // Act
        $result = $this->telegramAuthService->getUserAccountInfo($chatId);

        // Assert
        $this->assertEquals([], $result);
    }

    public function test_get_user_account_info_with_mixed_success_and_error_responses()
    {
        // Arrange
        $chatId = '123456789';
        $successBalance = ['balance' => '50.00'];
        $successUserInfo = ['fio' => 'Jane Doe'];
        $errorTariff = ['error' => true, 'message' => 'Tariff not found'];
        $successAdditionalTariff = ['tariff_name' => 'Basic TV', 'tariff_value' => '99.00'];

        $this->billingApi->shouldReceive('getUserBalance')->with($chatId)->once()->andReturn($successBalance);
        $this->billingApi->shouldReceive('getUserInfo')->with($chatId)->once()->andReturn($successUserInfo);
        $this->billingApi->shouldReceive('getTariffInfo')->with($chatId)->once()->andReturn($errorTariff);
        $this->billingApi->shouldReceive('getAdditionalServiceTariff')->with($chatId)->once()->andReturn($successAdditionalTariff);

        // Act
        $result = $this->telegramAuthService->getUserAccountInfo($chatId);

        // Assert
        $this->assertIsArray($result);
        $this->assertEquals($successBalance, $result['balance']);
        $this->assertEquals($successUserInfo, $result['user_info']);
        $this->assertEquals($errorTariff, $result['tariff']);
        $this->assertEquals($successAdditionalTariff, $result['additional_service_tariff']);
    }

    public function test_get_user_account_info_calls_all_billing_methods_in_correct_order()
    {
        // Arrange
        $chatId = '123456789';

        $this->billingApi->shouldReceive('getUserBalance')->with($chatId)->once()->ordered()->andReturn([]);
        $this->billingApi->shouldReceive('getUserInfo')->with($chatId)->once()->ordered()->andReturn([]);
        $this->billingApi->shouldReceive('getTariffInfo')->with($chatId)->once()->ordered()->andReturn([]);
        $this->billingApi->shouldReceive('getAdditionalServiceTariff')->with($chatId)->once()->ordered()->andReturn([]);

        // Act
        $result = $this->telegramAuthService->getUserAccountInfo($chatId);

        // Assert
        $this->assertIsArray($result);
        $this->assertCount(4, $result);
    }
}