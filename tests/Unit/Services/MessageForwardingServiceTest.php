<?php

namespace Tests\Unit\Services;

use App\Bots\FeedbackBot\Services\GroupContextService;
use App\Bots\FeedbackBot\Services\MessageForwardingService;
use App\Exceptions\AppLevelException;
use App\Models\Group;
use App\Models\GroupState;
use App\Models\User;
use App\Services\TelegramBotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Telegram\Bot\Api;
use Tests\TestCase;

class MessageForwardingServiceTest extends TestCase
{
    use RefreshDatabase;

    private MessageForwardingService $messageForwardingService;

    private TelegramBotService $telegramBotService;

    private GroupContextService $groupContextService;

    private Api $feedbackBot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->feedbackBot = Mockery::mock(Api::class);
        $this->telegramBotService = Mockery::mock(TelegramBotService::class);
        $this->groupContextService = Mockery::mock(GroupContextService::class);

        $this->telegramBotService
            ->shouldReceive('feedbackBot')
            ->andReturn($this->feedbackBot);

        $this->messageForwardingService = new MessageForwardingService(
            $this->telegramBotService,
            $this->groupContextService
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_can_forward_customer_message_to_support()
    {
        // Arrange
        $customer = User::factory()->create(['telegram_chat_id' => '12345']);
        $group = Group::factory()->create(['chat_id' => '-100987654321']);
        $groupState = GroupState::factory()->create([
            'group_id' => $group->id,
            'user_id' => $customer->id,
        ]);
        $groupState->setRelation('group', $group);

        $this->feedbackBot
            ->shouldReceive('forwardMessage')
            ->once()
            ->with([
                'chat_id' => '-100987654321',
                'from_chat_id' => '12345',
                'message_id' => 123,
            ]);

        // Act
        $this->messageForwardingService->forwardCustomerMessageToSupport(
            $customer,
            $groupState,
            123
        );

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }

    public function test_it_can_forward_support_message_to_customer()
    {
        // Arrange
        $customer = User::factory()->create(['telegram_chat_id' => '12345']);
        $group = Group::factory()->create(['chat_id' => '-100987654321']);
        $groupState = GroupState::factory()->create([
            'group_id' => $group->id,
            'user_id' => $customer->id,
        ]);
        $groupState->setRelation('group', $group);

        $this->feedbackBot
            ->shouldReceive('forwardMessage')
            ->once()
            ->with([
                'chat_id' => '12345',
                'from_chat_id' => '-100987654321',
                'message_id' => 456,
            ]);

        // Act
        $this->messageForwardingService->forwardSupportMessageToCustomer(
            $customer,
            $groupState,
            456
        );

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }

    public function test_it_throws_exception_when_group_not_found()
    {
        // Arrange
        $customer = User::factory()->create();
        $groupState = GroupState::factory()->create([
            'user_id' => $customer->id,
        ]);
        $groupState->setRelation('group', null);

        // Act & Assert
        $this->expectException(AppLevelException::class);
        $this->messageForwardingService->forwardCustomerMessageToSupport(
            $customer,
            $groupState,
            123
        );
    }

    public function test_it_throws_exception_when_user_not_assigned_to_group()
    {
        // Arrange
        $customer = User::factory()->create();
        $otherUser = User::factory()->create();
        $group = Group::factory()->create(['chat_id' => '-100987654321']);
        $groupState = GroupState::factory()->create([
            'group_id' => $group->id,
            'user_id' => $otherUser->id, // Different user
        ]);
        $groupState->setRelation('group', $group);

        // Act & Assert
        $this->expectException(AppLevelException::class);
        $this->messageForwardingService->forwardCustomerMessageToSupport(
            $customer,
            $groupState,
            123
        );
    }
}
