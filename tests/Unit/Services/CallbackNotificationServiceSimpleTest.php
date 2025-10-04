<?php

namespace Tests\Unit\Services;

use App\Models\User;
use App\Services\CallbackNotificationService;
use App\Services\TelegramBotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class CallbackNotificationServiceSimpleTest extends TestCase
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
            ]));

        $this->telegramBotService->shouldReceive('feedbackBot')->once()->andReturn($feedbackBot);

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
                'text' => 'Успіх!',
            ]));

        $this->telegramBotService->shouldReceive('feedbackBot')->once()->andReturn($feedbackBot);

        // Act
        $result = $this->notificationService->sendSuccessNotification($user, 'Успіх!');

        // Assert
        $this->assertTrue($result);
    }

    public function test_it_handles_operation_results()
    {
        // Arrange
        $user = User::factory()->create();
        $successResult = ['success' => true, 'message' => 'Все добре'];
        
        $feedbackBot = Mockery::mock(\Telegram\Bot\Api::class);
        $feedbackBot->shouldReceive('sendMessage')->once();

        $this->telegramBotService->shouldReceive('feedbackBot')->once()->andReturn($feedbackBot);

        // Act
        $result = $this->notificationService->sendOperationResult($user, $successResult, 'тестування');

        // Assert
        $this->assertTrue($result);
    }

    public function test_it_handles_telegram_errors_gracefully()
    {
        // Arrange
        $user = User::factory()->create();
        
        $feedbackBot = Mockery::mock(\Telegram\Bot\Api::class);
        $feedbackBot->shouldReceive('sendMessage')->once()
            ->andThrow(new \Exception('API error'));

        $this->telegramBotService->shouldReceive('feedbackBot')->once()->andReturn($feedbackBot);

        // Act
        $result = $this->notificationService->sendErrorNotification($user, 'тестуванні', 'Помилка');

        // Assert
        $this->assertFalse($result);
    }
}