<?php

namespace Tests\Unit\Services;

use App\Bots\FeedbackBot\Actions\GroupsAction;
use App\Bots\FeedbackBot\Services\AutocloseChatService;
use App\Models\ChatHistory;
use App\Models\Group;
use App\Models\GroupState;
use App\Models\User;
use App\Repositories\Contracts\ChatHistoryRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class AutocloseChatServiceTest extends TestCase
{
    use RefreshDatabase;

    private AutocloseChatService $autocloseChatService;

    private GroupsAction $groupsAction;

    protected function setUp(): void
    {
        parent::setUp();

        $this->groupsAction = Mockery::mock(GroupsAction::class);

        $this->autocloseChatService = new AutocloseChatService(
            app(ChatHistoryRepositoryInterface::class),
            $this->groupsAction
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_returns_correct_timeout_minutes()
    {
        $this->assertEquals(60, $this->autocloseChatService->getTimeoutMinutes());
    }

    public function test_it_processes_no_chats_when_none_exist()
    {
        $result = $this->autocloseChatService->processTimeoutChats();
        $this->assertEquals(0, $result);
    }

    public function test_it_processes_simple_timed_out_chat()
    {
        // Arrange
        $user = User::factory()->create();
        $group = Group::factory()->create();
        $groupState = GroupState::factory()->create([
            'group_id' => $group->id,
            'user_id' => $user->id,
        ]);

        $timedOutChat = ChatHistory::factory()->active()->create([
            'user_id' => $user->id,
            'group_id' => $group->id,
            'updated_at' => now()->subMinutes(70), // Timed out
        ]);

        $this->groupsAction
            ->shouldReceive('setAutoCloseChatting')
            ->once()
            ->with(Mockery::type(GroupState::class));

        // Act
        $result = $this->autocloseChatService->processTimeoutChats();

        // Assert
        $this->assertEquals(1, $result);
    }

    public function test_it_ignores_recent_active_chats()
    {
        // Arrange
        ChatHistory::factory()->active()->create([
            'updated_at' => now()->subMinutes(30), // Not timed out
        ]);

        // Act
        $result = $this->autocloseChatService->processTimeoutChats();

        // Assert
        $this->assertEquals(0, $result);
    }

    public function test_it_ignores_already_closed_chats()
    {
        // Arrange
        ChatHistory::factory()->closed()->create([
            'updated_at' => now()->subMinutes(70), // Would be timed out if active
        ]);

        // Act
        $result = $this->autocloseChatService->processTimeoutChats();

        // Assert
        $this->assertEquals(0, $result);
    }
}
