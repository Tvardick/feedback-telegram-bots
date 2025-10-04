<?php

namespace Tests\Unit\Actions;

use App\Bots\FeedbackBot\Actions\GroupSupportAction;
use App\DTO\Telegram\MessageUpdateDTO;
use App\Models\Group;
use App\Models\GroupState;
use App\Models\User;
use App\Bots\FeedbackBot\Services\GroupContextService;
use App\Bots\FeedbackBot\Services\MediaMessageService;
use Mockery;
use Tests\TestCase;

class GroupSupportActionTest extends TestCase
{
    private GroupSupportAction $groupSupportAction;
    private GroupContextService $groupContextService;
    private MediaMessageService $mediaMessageService;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->groupContextService = Mockery::mock(GroupContextService::class);
        $this->mediaMessageService = Mockery::mock(MediaMessageService::class);
        
        $this->groupSupportAction = new GroupSupportAction(
            $this->groupContextService,
            $this->mediaMessageService
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_can_handle_group_messages()
    {
        // Arrange
        $updates = Mockery::mock(MessageUpdateDTO::class);
        $updates->shouldReceive('isGroupChat')->andReturn(true);

        // Act
        $result = $this->groupSupportAction->canHandle($updates);

        // Assert
        $this->assertTrue($result);
    }

    public function test_it_cannot_handle_non_group_messages()
    {
        // Arrange
        $updates = Mockery::mock(MessageUpdateDTO::class);
        $updates->shouldReceive('isGroupChat')->andReturn(false);

        // Act
        $result = $this->groupSupportAction->canHandle($updates);

        // Assert
        $this->assertFalse($result);
    }

    public function test_it_can_handle_support_message_to_customer()
    {
        // Arrange
        $supportUser = User::factory()->make(['telegram_chat_id' => 123]);
        $customer = User::factory()->make(['telegram_chat_id' => 'customer_456']);
        $group = Group::factory()->make(['id' => 1, 'chat_id' => '-100123456789']);
        $groupState = GroupState::factory()->make([
            'group_id' => $group->id,
            'user_id' => $customer->id,
        ]);
        $groupState->setRelation('user', $customer);

        $updates = Mockery::mock(MessageUpdateDTO::class);
        $updates->shouldReceive('getGroupChatID')->andReturn(-100123456789);

        $this->groupContextService
            ->shouldReceive('findGroupByTelegramChatId')
            ->once()
            ->with(-100123456789, 123)
            ->andReturn($group);

        $this->groupContextService
            ->shouldReceive('validateSupportCanRespond')
            ->once()
            ->with($supportUser, $group);

        $this->groupContextService
            ->shouldReceive('getActiveGroupState')
            ->once()
            ->with($group)
            ->andReturn($groupState);

        $this->groupContextService
            ->shouldReceive('getCustomerFromGroupState')
            ->once()
            ->with($groupState)
            ->andReturn($customer);

        $this->mediaMessageService
            ->shouldReceive('processMessageAndRespond')
            ->once()
            ->with($updates, $customer);

        // Act
        $this->groupSupportAction->handle($updates, $supportUser);

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }
}