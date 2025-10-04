<?php

namespace Tests\Unit\Services;

use App\Bots\FeedbackBot\Actions\GroupsAction;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\ChatSessionCallbackService;
use App\Services\TelegramBotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class ChatSessionCallbackServiceTest extends TestCase
{
    use RefreshDatabase;

    private ChatSessionCallbackService $chatSessionService;
    private TelegramBotService $telegramBotService;
    private GroupsAction $groupsAction;

    protected function setUp(): void
    {
        parent::setUp();

        $this->telegramBotService = Mockery::mock(TelegramBotService::class);
        $this->groupsAction = Mockery::mock(GroupsAction::class);
        $this->chatSessionService = new ChatSessionCallbackService(
            $this->telegramBotService,
            $this->groupsAction
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_starts_chat_session_for_customer()
    {
        // Arrange
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);
        
        $this->groupsAction->shouldReceive('setStartChatting')
            ->once()
            ->with($customer);

        // Act
        $result = $this->chatSessionService->startChatSession($customer);

        // Assert
        $this->assertTrue($result['success']);
        $this->assertEquals(__('messages.chatting'), $result['message']);
    }

    public function test_it_prevents_support_from_starting_chat()
    {
        // Arrange
        $support = User::factory()->create(['role' => UserRole::SUPPORT]);

        // Act & Assert
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage(__('exceptions.access_denied'));

        $this->chatSessionService->startChatSession($support);
    }

    public function test_it_prevents_admin_from_starting_chat()
    {
        // Arrange
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);

        // Act & Assert
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Тільки клієнти можуть починати чат');

        $this->chatSessionService->startChatSession($admin);
    }

    public function test_it_stops_chat_session_for_any_user()
    {
        // Arrange
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);
        
        $this->groupsAction->shouldReceive('setStopChatting')
            ->once()
            ->with($customer);

        // Act
        $result = $this->chatSessionService->stopChatSession($customer);

        // Assert
        $this->assertTrue($result['success']);
        $this->assertEquals(__('messages.stopChatting'), $result['message']);
    }

    public function test_it_handles_telegram_errors_gracefully()
    {
        // Arrange
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);
        
        $this->groupsAction->shouldReceive('setStopChatting')
            ->once()
            ->andThrow(new \Exception('Service error'));

        // Act
        $result = $this->chatSessionService->stopChatSession($customer);

        // Assert
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Service error', $result['message']);
    }
}