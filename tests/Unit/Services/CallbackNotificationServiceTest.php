<?php

namespace Tests\Unit\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\CallbackNotificationService;
use App\Services\TelegramBotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class CallbackNotificationServiceTest extends TestCase
{
    use RefreshDatabase;

    private CallbackNotificationService $notificationService;
    private TelegramBotService $telegramBotService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->telegramBotService = Mockery::mock(TelegramBotService::class);
        $this->notificationService = new CallbackNotificationService($this->telegramBotService);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_sends_error_notification()
    {
        // Arrange
        $user = User::factory()->create();
        
        $feedbackBot = Mockery::mock(\Telegram\Bot\Api::class);
        $feedbackBot->shouldReceive('sendMessage')->once()
            ->with(Mockery::subset([
                'chat_id' => $user->telegram_chat_id,
                'text' => 'Помилка при тестуванні: Тестова помилка',
            ]))
            ->andReturn(Mockery::mock(\Telegram\Bot\Objects\Message::class));

        $this->telegramBotService
            ->shouldReceive('feedbackBot')
            ->once()
            ->andReturn($feedbackBot);

        // Act
        $result = $this->notificationService->sendErrorNotification($user, 'тестуванні', 'Тестова помилка');

        // Assert
        $this->assertTrue($result);
    }

    public function test_it_sends_success_notification()
    {
        // Arrange
        $user = User::factory()->create();
        
        $feedbackBot = Mockery::mock(\Telegram\Bot\Api::class);
        $feedbackBot->shouldReceive('sendMessage')->once()
            ->with(Mockery::subset([
                'chat_id' => $user->telegram_chat_id,
                'text' => 'Успішне повідомлення',
            ]))
            ->andReturn(Mockery::mock(\Telegram\Bot\Objects\Message::class));

        $this->telegramBotService
            ->shouldReceive('feedbackBot')
            ->once()
            ->andReturn($feedbackBot);

        // Act
        $result = $this->notificationService->sendSuccessNotification($user, 'Успішне повідомлення');

        // Assert
        $this->assertTrue($result);
    }

    public function test_it_sends_operation_result_success()
    {
        // Arrange
        $user = User::factory()->create();
        $operationResult = [
            'success' => true,
            'message' => 'Операція успішна'
        ];
        
        $feedbackBot = Mockery::mock(\Telegram\Bot\Api::class);
        $feedbackBot->shouldReceive('sendMessage')->once()
            ->andReturn(Mockery::mock(\Telegram\Bot\Objects\Message::class));

        $this->telegramBotService
            ->shouldReceive('feedbackBot')
            ->once()
            ->andReturn($feedbackBot);

        // Act
        $result = $this->notificationService->sendOperationResult($user, $operationResult, 'тестуванні');

        // Assert
        $this->assertTrue($result);
    }

    public function test_it_sends_operation_result_failure()
    {
        // Arrange
        $user = User::factory()->create();
        $operationResult = [
            'success' => false,
            'message' => 'Операція провалена'
        ];
        
        $feedbackBot = Mockery::mock(\Telegram\Bot\Api::class);
        $feedbackBot->shouldReceive('sendMessage')->once()
            ->with(Mockery::subset([
                'text' => 'Помилка при тестуванні: Операція провалена',
            ]))
            ->andReturn(Mockery::mock(\Telegram\Bot\Objects\Message::class));

        $this->telegramBotService
            ->shouldReceive('feedbackBot')
            ->once()
            ->andReturn($feedbackBot);

        // Act
        $result = $this->notificationService->sendOperationResult($user, $operationResult, 'тестуванні');

        // Assert
        $this->assertTrue($result);
    }

    public function test_it_sends_callback_notification_with_context()
    {
        // Arrange
        $user = User::factory()->create();
        $context = ['additional_info' => 'test'];
        
        $feedbackBot = Mockery::mock(\Telegram\Bot\Api::class);
        $feedbackBot->shouldReceive('sendMessage')->once()
            ->andReturn(Mockery::mock(\Telegram\Bot\Objects\Message::class));

        $this->telegramBotService
            ->shouldReceive('feedbackBot')
            ->once()
            ->andReturn($feedbackBot);

        // Act
        $result = $this->notificationService->sendCallbackNotification(
            $user, 
            'test_callback', 
            'Тестове повідомлення', 
            $context
        );

        // Assert
        $this->assertTrue($result);
    }

    public function test_it_sends_invalid_callback_notification()
    {
        // Arrange
        $user = User::factory()->create();
        
        $feedbackBot = Mockery::mock(\Telegram\Bot\Api::class);
        $feedbackBot->shouldReceive('sendMessage')->once()
            ->with(Mockery::subset([
                'text' => 'Помилка при обробці callback: Неправильні дані callback: invalid_data',
            ]))
            ->andReturn(Mockery::mock(\Telegram\Bot\Objects\Message::class));

        $this->telegramBotService
            ->shouldReceive('feedbackBot')
            ->once()
            ->andReturn($feedbackBot);

        // Act
        $result = $this->notificationService->sendInvalidCallbackNotification($user, 'invalid_data');

        // Assert
        $this->assertTrue($result);
    }

    public function test_it_handles_telegram_errors_gracefully()
    {
        // Arrange
        $user = User::factory()->create();
        
        $feedbackBot = Mockery::mock(\Telegram\Bot\Api::class);
        $feedbackBot->shouldReceive('sendMessage')->once()
            ->andThrow(new \Exception('Telegram API error'));

        $this->telegramBotService
            ->shouldReceive('feedbackBot')
            ->once()
            ->andReturn($feedbackBot);

        // Act
        $result = $this->notificationService->sendErrorNotification($user, 'тестуванні', 'Помилка');

        // Assert
        $this->assertFalse($result);
    }
}