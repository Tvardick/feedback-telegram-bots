<?php

namespace Tests\Unit\Services;

use App\Bots\FeedbackBot\Services\GroupContextService;
use App\Bots\FeedbackBot\Services\MessageForwardingService;
use App\DTO\Telegram\EditedMessageUpdateDTO;
use App\DTO\Telegram\TelegramUserDTO;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\EditedMessageService;
use App\Services\TelegramBotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class EditedMessageServiceTest extends TestCase
{
    use RefreshDatabase;

    private EditedMessageService $editedMessageService;

    private TelegramBotService $botService;

    private MessageForwardingService $messageForwardingService;

    private GroupContextService $groupContextService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->botService = Mockery::mock(TelegramBotService::class);
        $this->messageForwardingService = Mockery::mock(MessageForwardingService::class);
        $this->groupContextService = Mockery::mock(GroupContextService::class);

        $this->editedMessageService = new EditedMessageService(
            $this->botService,
            $this->messageForwardingService,
            $this->groupContextService
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_processes_private_chat_edited_message()
    {
        // Arrange
        $customer = User::factory()->make(['role' => UserRole::CUSTOMER]);
        $editedMessage = $this->createEditedMessageDTO(12345, 'Edited customer message');

        $this->messageForwardingService
            ->shouldReceive('forwardEditedMessageToSupport')
            ->once()
            ->with($editedMessage, $customer);

        // Act
        $this->editedMessageService->processEditedMessage($editedMessage, $customer);

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }

    public function test_it_processes_group_chat_edited_message()
    {
        // Arrange
        $support = User::factory()->make(['role' => UserRole::SUPPORT]);
        $customer = User::factory()->make(['role' => UserRole::CUSTOMER]);
        $editedMessage = $this->createEditedMessageDTO(-1001234567890, 'Edited support message', 'group');
        $mockGroupState = Mockery::mock(\App\Models\GroupState::class);

        $this->groupContextService
            ->shouldReceive('findUserActiveGroup')
            ->once()
            ->with($support)
            ->andReturn($mockGroupState);

        $this->groupContextService
            ->shouldReceive('getCustomerFromGroupState')
            ->once()
            ->with($mockGroupState)
            ->andReturn($customer);

        $this->messageForwardingService
            ->shouldReceive('forwardEditedMessageToCustomer')
            ->once()
            ->with($editedMessage, $support, $customer);

        // Act
        $this->editedMessageService->processEditedMessage($editedMessage, $support);

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }

    public function test_it_handles_errors_gracefully()
    {
        // Arrange
        $customer = User::factory()->make(['telegram_chat_id' => '12345']);
        $editedMessage = $this->createEditedMessageDTO(12345, 'Test message');

        $this->messageForwardingService
            ->shouldReceive('forwardEditedMessageToSupport')
            ->once()
            ->andThrow(new \Exception('Forwarding failed'));

        $feedbackBot = Mockery::mock(\Telegram\Bot\Api::class);
        $feedbackBot->shouldReceive('sendMessage')->once()
            ->with(Mockery::subset([
                'chat_id' => '12345',
                'text' => 'Помилка при обробці відредагованого повідомлення: Forwarding failed',
            ]));

        $this->botService
            ->shouldReceive('feedbackBot')
            ->once()
            ->andReturn($feedbackBot);

        // Act
        $this->editedMessageService->processEditedMessage($editedMessage, $customer);

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }

    public function test_it_identifies_private_chat_correctly()
    {
        // Arrange
        $customer = User::factory()->make(['role' => UserRole::CUSTOMER]);
        $privateEditedMessage = $this->createEditedMessageDTO(12345, 'Private message');

        $this->messageForwardingService
            ->shouldReceive('forwardEditedMessageToSupport')
            ->once();

        // Act
        $this->editedMessageService->processEditedMessage($privateEditedMessage, $customer);

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }

    public function test_it_identifies_group_chat_correctly()
    {
        // Arrange
        $support = User::factory()->make(['role' => UserRole::SUPPORT]);
        $customer = User::factory()->make(['role' => UserRole::CUSTOMER]);
        $groupEditedMessage = $this->createEditedMessageDTO(-1001234567890, 'Group message', 'group');
        $mockGroupState = Mockery::mock(\App\Models\GroupState::class);

        $this->groupContextService
            ->shouldReceive('findUserActiveGroup')
            ->once()
            ->with($support)
            ->andReturn($mockGroupState);

        $this->groupContextService
            ->shouldReceive('getCustomerFromGroupState')
            ->once()
            ->with($mockGroupState)
            ->andReturn($customer);

        $this->messageForwardingService
            ->shouldReceive('forwardEditedMessageToCustomer')
            ->once()
            ->with($groupEditedMessage, $support, $customer);

        // Act
        $this->editedMessageService->processEditedMessage($groupEditedMessage, $support);

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }

    private function createEditedMessageDTO(int $chatId, string $text, string $chat_type = 'private'): EditedMessageUpdateDTO
    {
        return new EditedMessageUpdateDTO(
            update_id: 123456,
            from: new TelegramUserDTO(
                id: 987654321,
                first_name: 'Test',
                username: 'testuser'
            ),
            chat_id: $chatId,
            chat_type: $chat_type ?? 'private',
            message_id: 789,
            text: $text
        );
    }
}
