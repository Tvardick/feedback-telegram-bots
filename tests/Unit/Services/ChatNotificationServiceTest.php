<?php

namespace Tests\Unit\Services;

use App\Models\Group;
use App\Models\GroupState;
use App\Models\User;
use App\Services\BillingApiService;
use App\Services\ChatNotificationService;
use App\Services\TelegramBotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Telegram\Bot\Api;
use Telegram\Bot\Objects\Message;
use Tests\TestCase;

class ChatNotificationServiceTest extends TestCase
{
    use RefreshDatabase;

    private ChatNotificationService $chatNotificationService;

    private TelegramBotService $telegramBotService;

    private BillingApiService $billingApiService;

    private Api $feedbackBot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->feedbackBot = Mockery::mock(Api::class);
        $this->telegramBotService = Mockery::mock(TelegramBotService::class);
        $this->telegramBotService
            ->shouldReceive('feedbackBot')
            ->andReturn($this->feedbackBot);

        $this->billingApiService = Mockery::mock(BillingApiService::class);

        $this->chatNotificationService = new ChatNotificationService(
            $this->telegramBotService,
            $this->billingApiService
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_can_notify_group_about_new_chat()
    {
        // Arrange
        $user = User::factory()->create();
        $group = Group::factory()->create(['id' => 123]);
        $groupState = GroupState::factory()->create([
            'group_id' => $group->id,
            'user_id' => $user->id,
        ]);
        $groupState->setRelation('group', $group);

        config(['telegram.channels.feedback_bot.feedback_group' => 'test_group_chat_id']);

        $mockMessage = Mockery::mock(Message::class);
        $this->feedbackBot
            ->shouldReceive('sendMessage')
            ->once()
            ->with(Mockery::on(function ($params) {
                return $params['chat_id'] === 'test_group_chat_id'
                    && str_contains($params['text'], 'Нове повідомлення від Абона')
                    && isset($params['reply_markup']);
            }))
            ->andReturn($mockMessage);

        // Act
        $result = $this->chatNotificationService->notifyGroupAboutNewChat($groupState, $user);

        // Assert
        $this->assertNull($result); // Method returns void
        // Mockery expectations are automatically verified
    }

    public function test_it_can_notify_about_chat_end()
    {
        // Arrange
        $user = User::factory()->create();
        $group = Group::factory()->create(['chat_id' => 'group_chat_id']);
        $groupState = GroupState::factory()->create([
            'group_id' => $group->id,
            'user_id' => $user->id,
        ]);
        $groupState->setRelation('group', $group);

        $mockMessage = Mockery::mock(Message::class);
        $this->feedbackBot
            ->shouldReceive('sendMessage')
            ->once()
            ->with(Mockery::on(function ($params) {
                return $params['chat_id'] === 'group_chat_id'
                    && $params['text'] === __('messages.endChat');
            }))
            ->andReturn($mockMessage);

        // Act
        $result = $this->chatNotificationService->notifyAboutChatEnd($groupState);

        // Assert
        $this->assertNull($result); // Method returns void
        // Mockery expectations are automatically verified
    }

    public function test_it_can_notify_about_auto_close()
    {
        // Arrange
        $user = User::factory()->create(['telegram_chat_id' => 'user_chat_id']);
        $group = Group::factory()->create([
            'chat_id' => 'group_chat_id',
            'name' => 'Test Group',
        ]);
        $groupState = GroupState::factory()->create([
            'group_id' => $group->id,
            'user_id' => $user->id,
        ]);
        $groupState->setRelation('group', $group);
        $groupState->setRelation('user', $user);

        config(['telegram.channels.feedback_bot.feedback_group' => 'feedback_group_chat_id']);

        $mockMessage = Mockery::mock(Message::class);
        $this->feedbackBot
            ->shouldReceive('sendMessage')
            ->times(3)
            ->with(Mockery::on(function ($params) {
                return in_array($params['chat_id'], [
                    'feedback_group_chat_id',
                    'user_chat_id',
                    'group_chat_id',
                ]);
            }))
            ->andReturn($mockMessage);

        // Act
        $result = $this->chatNotificationService->notifyAboutAutoClose($groupState);

        // Assert
        $this->assertNull($result); // Method returns void
        // Verify that all 3 messages were sent (handled by Mockery expectations)
        $this->assertTrue(true); // Explicit assertion that test passed
    }
}
