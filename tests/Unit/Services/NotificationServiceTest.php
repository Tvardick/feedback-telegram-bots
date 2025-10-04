<?php

namespace Tests\Unit\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Repositories\Contracts\AuthTokenRepositoryInterface;
use App\Services\NotificationService;
use App\Services\TelegramBotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class NotificationServiceTest extends TestCase
{
    use RefreshDatabase;

    private NotificationService $notificationService;

    private TelegramBotService $telegramBotService;

    private AuthTokenRepositoryInterface $authTokenRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->telegramBotService = Mockery::mock(TelegramBotService::class);
        $this->authTokenRepository = Mockery::mock(AuthTokenRepositoryInterface::class);
        $messageBuilder = Mockery::mock(\App\Services\AuthMessageBuilderService::class);
        $keyboardService = Mockery::mock(\App\Services\TelegramKeyboardService::class);
        $this->notificationService = new NotificationService($this->telegramBotService, $this->authTokenRepository, $messageBuilder, $keyboardService);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_validates_sender_permissions_for_customer()
    {
        // Arrange
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);

        // Act & Assert
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage(__('messages.you_are_not_a_superuser'));

        $this->notificationService->notifyAllUsers('Test message', $customer);
    }

    public function test_it_validates_sender_permissions_for_support()
    {
        // Arrange
        $support = User::factory()->create(['role' => UserRole::SUPPORT]);

        // Act & Assert
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage(__('messages.you_are_not_a_superuser'));

        $this->notificationService->notifyAllUsers('Test message', $support);
    }

    public function test_it_allows_admin_to_send_notifications()
    {
        // Arrange
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);

        // Mock API response
        $mockBot = Mockery::mock(\Telegram\Bot\Api::class);
        $mockMessage = Mockery::mock(\Telegram\Bot\Objects\Message::class);
        $mockBot->shouldReceive('sendMessage')
            ->andReturn($mockMessage);

        $this->telegramBotService
            ->shouldReceive('informerBot')
            ->andReturn($mockBot);

        // Act - Should not throw exception
        $result = $this->notificationService->notifyAllUsers('Test', $admin);

        // Assert
        $this->assertIsArray($result);
        $this->assertArrayHasKey('sent', $result);
        $this->assertArrayHasKey('failed', $result);
        $this->assertArrayHasKey('details', $result);
    }

    public function test_it_calls_notify_about_feedback_bot()
    {
        // Arrange
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);

        // Mock the response
        $mockBot = Mockery::mock(\Telegram\Bot\Api::class);
        $mockMessage = Mockery::mock(\Telegram\Bot\Objects\Message::class);
        $mockBot->shouldReceive('sendMessage')
            ->andReturn($mockMessage);

        $this->telegramBotService
            ->shouldReceive('informerBot')
            ->andReturn($mockBot);

        // Act
        $result = $this->notificationService->notifyAboutFeedbackBot($admin);

        // Assert
        $this->assertIsArray($result);
        $this->assertArrayHasKey('sent', $result);
    }

    public function test_it_returns_proper_result_structure()
    {
        // Arrange
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);

        $mockBot = Mockery::mock(\Telegram\Bot\Api::class);
        $mockMessage = Mockery::mock(\Telegram\Bot\Objects\Message::class);
        $mockBot->shouldReceive('sendMessage')
            ->andReturn($mockMessage);

        $this->telegramBotService
            ->shouldReceive('informerBot')
            ->andReturn($mockBot);

        // Act
        $result = $this->notificationService->notifyAllUsers('Test', $admin);

        // Assert
        $this->assertIsArray($result);
        $this->assertArrayHasKey('sent', $result);
        $this->assertArrayHasKey('failed', $result);
        $this->assertArrayHasKey('details', $result);
        $this->assertIsInt($result['sent']);
        $this->assertIsInt($result['failed']);
        $this->assertIsArray($result['details']);
    }

    public function test_build_auth_success_message_includes_additional_service_tariff()
    {
        // Arrange
        $userInfo = [
            'user_info' => [
                'fio' => 'Іван Іваненко',
                'dogovor' => '12345',
                'addr' => 'вул. Шевченка, 1',
            ],
            'balance' => [
                'balance' => '150.50',
            ],
            'tariff' => [
                'tariff_name' => 'Інтернет Базовий',
                'tariff_value' => '200.00',
            ],
            'additional_service_tariff' => [
                'tariff_name' => 'Premium TV',
                'tariff_value' => '120.00',
            ],
        ];

        // Use reflection to access private method
        $reflection = new \ReflectionClass($this->notificationService);
        $method = $reflection->getMethod('buildAuthSuccessMessage');
        $method->setAccessible(true);

        // Act
        $message = $method->invoke($this->notificationService, $userInfo);

        // Assert
        $this->assertStringContainsString('✅ *Успішна аутентифікація!*', $message);
        $this->assertStringContainsString('👤 *Особисті дані:*', $message);
        $this->assertStringContainsString('• ПІБ: Іван Іваненко', $message);
        $this->assertStringContainsString('• Договір: 12345', $message);
        $this->assertStringContainsString('• Адреса: вул. Шевченка, 1', $message);
        $this->assertStringContainsString('💰 *Баланс:* 150.50 грн', $message);
        $this->assertStringContainsString('📋 *Інтернет тариф:*', $message);
        $this->assertStringContainsString('• Назва: Інтернет Базовий', $message);
        $this->assertStringContainsString('• Вартість: 200.00 грн', $message);
        $this->assertStringContainsString('📺 *Додаткові послуги:*', $message);
        $this->assertStringContainsString('• Назва: Premium TV', $message);
        $this->assertStringContainsString('• Вартість: 120.00 грн', $message);
        $this->assertStringContainsString('🎛 Використовуйте команди бота', $message);
    }

    public function test_build_auth_success_message_handles_missing_additional_service_tariff()
    {
        // Arrange
        $userInfo = [
            'user_info' => ['fio' => 'Петро Петренко'],
            'balance' => ['balance' => '75.00'],
            'tariff' => ['tariff_name' => 'Стандарт', 'tariff_value' => '150.00'],
            // No additional_service_tariff
        ];

        // Use reflection to access private method
        $reflection = new \ReflectionClass($this->notificationService);
        $method = $reflection->getMethod('buildAuthSuccessMessage');
        $method->setAccessible(true);

        // Act
        $message = $method->invoke($this->notificationService, $userInfo);

        // Assert
        $this->assertStringContainsString('✅ *Успішна аутентифікація!*', $message);
        $this->assertStringContainsString('💰 *Баланс:* 75.00 грн', $message);
        $this->assertStringContainsString('📋 *Інтернет тариф:*', $message);
        $this->assertStringNotContainsString('📺 *Додаткові послуги:*', $message);
        $this->assertStringNotContainsString('Premium TV', $message);
    }

    public function test_build_auth_success_message_handles_error_in_additional_service_tariff()
    {
        // Arrange
        $userInfo = [
            'user_info' => ['fio' => 'Марія Мар\'янович'],
            'balance' => ['balance' => '300.00'],
            'tariff' => ['tariff_name' => 'Преміум', 'tariff_value' => '400.00'],
            'additional_service_tariff' => ['error' => true, 'message' => 'Service not available'],
        ];

        // Use reflection to access private method
        $reflection = new \ReflectionClass($this->notificationService);
        $method = $reflection->getMethod('buildAuthSuccessMessage');
        $method->setAccessible(true);

        // Act
        $message = $method->invoke($this->notificationService, $userInfo);

        // Assert
        $this->assertStringContainsString('✅ *Успішна аутентифікація!*', $message);
        $this->assertStringContainsString('💰 *Баланс:* 300.00 грн', $message);
        $this->assertStringContainsString('📋 *Інтернет тариф:*', $message);
        $this->assertStringNotContainsString('📺 *Додаткові послуги:*', $message);
    }

    public function test_build_auth_success_message_with_missing_data_shows_default_values()
    {
        // Arrange
        $userInfo = [
            'user_info' => ['fio' => ''],
            'balance' => [],
            'tariff' => ['tariff_name' => ''],
            'additional_service_tariff' => ['tariff_name' => '', 'tariff_value' => ''],
        ];

        // Use reflection to access private method
        $reflection = new \ReflectionClass($this->notificationService);
        $method = $reflection->getMethod('buildAuthSuccessMessage');
        $method->setAccessible(true);

        // Act
        $message = $method->invoke($this->notificationService, $userInfo);

        // Assert
        $this->assertStringContainsString('• ПІБ: Н/Д', $message);
        $this->assertStringContainsString('💰 *Баланс:* Н/Д грн', $message);
        $this->assertStringContainsString('• Назва: Н/Д', $message);
        $this->assertStringContainsString('• Вартість: Н/Д грн', $message);
    }

    public function test_build_auth_success_message_only_with_additional_service_tariff()
    {
        // Arrange
        $userInfo = [
            'additional_service_tariff' => [
                'tariff_name' => 'Digital TV Package',
                'tariff_value' => '89.99',
            ],
        ];

        // Use reflection to access private method
        $reflection = new \ReflectionClass($this->notificationService);
        $method = $reflection->getMethod('buildAuthSuccessMessage');
        $method->setAccessible(true);

        // Act
        $message = $method->invoke($this->notificationService, $userInfo);

        // Assert
        $this->assertStringContainsString('✅ *Успішна аутентифікація!*', $message);
        $this->assertStringContainsString('📺 *Додаткові послуги:*', $message);
        $this->assertStringContainsString('• Назва: Digital TV Package', $message);
        $this->assertStringContainsString('• Вартість: 89.99 грн', $message);
        $this->assertStringNotContainsString('👤 *Особисті дані:*', $message);
        $this->assertStringNotContainsString('💰 *Баланс:*', $message);
        $this->assertStringNotContainsString('📋 *Інтернет тариф:*', $message);
    }
}
