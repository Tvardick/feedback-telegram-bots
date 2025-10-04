<?php

namespace Tests\Unit\Actions;

use App\Bots\FeedbackBot\Actions\ChattingAction;
use App\DTO\Telegram\MessageUpdateDTO;
use App\Models\Group;
use App\Models\GroupState;
use App\Models\User;
use App\Bots\FeedbackBot\Services\CustomerChatSessionService;
use App\Bots\FeedbackBot\Services\MessageForwardingService;
use App\Services\TelegramBotService;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use Mockery;
use Tests\TestCase;

class ChattingActionTest extends TestCase
{
    private ChattingAction $chattingAction;
    private MessageForwardingService $messageForwardingService;
    private CustomerChatSessionService $sessionService;
    private TelegramBotService $botService;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->messageForwardingService = Mockery::mock(MessageForwardingService::class);
        $this->sessionService = Mockery::mock(CustomerChatSessionService::class);
        $this->botService = Mockery::mock(TelegramBotService::class);
        
        $this->chattingAction = new ChattingAction(
            $this->messageForwardingService,
            $this->sessionService,
            $this->botService
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_can_handle_message_updates()
    {
        // Arrange
        $updates = Mockery::mock(MessageUpdateDTO::class);
        $updates->shouldReceive('isPrivateChat')->andReturn(true);
        $updates->shouldReceive('isCommand')->andReturn(false);
        $updates->shouldReceive('hasText')->andReturn(true);

        // Act
        $result = $this->chattingAction->canHandle($updates);

        // Assert
        $this->assertTrue($result);
    }

    public function test_it_cannot_handle_command_updates()
    {
        // Arrange
        $updates = Mockery::mock(MessageUpdateDTO::class);
        $updates->shouldReceive('isPrivateChat')->andReturn(true);
        $updates->shouldReceive('isCommand')->andReturn(true);

        // Act
        $result = $this->chattingAction->canHandle($updates);

        // Assert
        $this->assertFalse($result);
    }

    public function test_it_cannot_handle_empty_messages()
    {
        // Arrange
        $updates = Mockery::mock(MessageUpdateDTO::class);
        $updates->shouldReceive('isPrivateChat')->andReturn(true);
        $updates->shouldReceive('isCommand')->andReturn(false);
        $updates->shouldReceive('hasText')->andReturn(false);
        $updates->shouldReceive('hasMedia')->andReturn(false);

        // Act
        $result = $this->chattingAction->canHandle($updates);

        // Assert
        $this->assertFalse($result);
    }

    public function test_it_cannot_handle_group_messages()
    {
        // Arrange
        $updates = Mockery::mock(MessageUpdateDTO::class);
        $updates->shouldReceive('isPrivateChat')->andReturn(false);

        // Act
        $result = $this->chattingAction->canHandle($updates);

        // Assert
        $this->assertFalse($result);
    }

    public function test_it_can_handle_customer_message()
    {
        // Arrange
        $user = User::factory()->make([
            'id' => 'test-user-id',
            'role' => UserRole::CUSTOMER,
            'status' => UserStatus::CHATTING
        ]);
        $group = Group::factory()->make(['id' => 'test-group-id']);
        $groupState = GroupState::factory()->make([
            'user_id' => $user->id,
            'group_id' => $group->id,
        ]);
        $groupState->setRelation('group', $group);

        $updates = Mockery::mock(MessageUpdateDTO::class);
        $updates->shouldReceive('getMessageID')->andReturn(123);

        $this->sessionService
            ->shouldReceive('findActiveSession')
            ->once()
            ->with($user)
            ->andReturn($groupState);

        $this->messageForwardingService
            ->shouldReceive('forwardCustomerMessageToSupport')
            ->once()
            ->with($user, $groupState, 123);

        $this->sessionService
            ->shouldReceive('updateSessionActivity')
            ->once()
            ->with($user);

        // Act
        $this->chattingAction->handle($updates, $user);

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }

    public function test_it_sends_no_active_session_message_for_customer_without_chat_status()
    {
        // Arrange
        $user = User::factory()->make([
            'id' => 'test-user-id',
            'telegram_chat_id' => '123456789',
            'role' => UserRole::CUSTOMER,
            'status' => UserStatus::ACTIVE  // НЕ CHATTING
        ]);

        $updates = Mockery::mock(MessageUpdateDTO::class);

        $feedbackBot = Mockery::mock(\Telegram\Bot\Api::class);
        $this->botService->shouldReceive('feedbackBot')->andReturn($feedbackBot);

        $feedbackBot->shouldReceive('sendMessage')
            ->once()
            ->with(Mockery::on(function ($params) use ($user) {
                return $params['chat_id'] === $user->telegram_chat_id
                    && str_contains($params['text'], 'немає активної сесії')
                    && $params['parse_mode'] === 'Markdown'
                    && isset($params['reply_markup']);
            }));

        // Act
        $this->chattingAction->handle($updates, $user);

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }

    public function test_it_can_handle_media_messages()
    {
        // Arrange
        $updates = Mockery::mock(MessageUpdateDTO::class);
        $updates->shouldReceive('isPrivateChat')->andReturn(true);
        $updates->shouldReceive('isCommand')->andReturn(false);
        $updates->shouldReceive('hasText')->andReturn(false);
        $updates->shouldReceive('hasMedia')->andReturn(true);

        // Act
        $result = $this->chattingAction->canHandle($updates);

        // Assert
        $this->assertTrue($result);
    }
}