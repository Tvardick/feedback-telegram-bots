<?php

namespace Tests\Unit\Services;

use App\Enums\ChatHistoryState;
use App\Enums\UserStatus;
use App\Models\ChatHistory;
use App\Models\Group;
use App\Models\GroupState;
use App\Models\User;
use App\Repositories\Contracts\ChatHistoryRepositoryInterface;
use App\Services\ChatSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class ChatSessionServiceTest extends TestCase
{
    use RefreshDatabase;

    private ChatSessionService $chatSessionService;

    private ChatHistoryRepositoryInterface $chatHistoryRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->chatHistoryRepository = Mockery::mock(ChatHistoryRepositoryInterface::class);
        $this->chatSessionService = new ChatSessionService($this->chatHistoryRepository);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_can_start_chat_session()
    {
        $user = User::factory()->create(['status' => UserStatus::ACTIVE]);
        $group = Group::factory()->create();
        $groupState = GroupState::factory()->create([
            'group_id' => $group->id,
            'user_id' => $user->id,
        ]);

        $this->chatHistoryRepository
            ->shouldReceive('createForUser')
            ->once()
            ->with($user, [
                'group_id' => $group->id,
                'state' => ChatHistoryState::ACTIVE,
            ]);

        $this->chatSessionService->startChatSession($user, $groupState);

        $this->assertEquals(UserStatus::CHATTING, $user->fresh()->status);
    }

    public function test_it_can_stop_chat_session()
    {
        $user = User::factory()->create(['status' => UserStatus::CHATTING]);
        $chatHistory = Mockery::mock(ChatHistory::class);
        $chatHistory->shouldReceive('update')
            ->once()
            ->with(Mockery::on(function ($params) {
                return isset($params['state']) && $params['state'] === ChatHistoryState::CLOSED
                    && isset($params['closed_at']);
            }))
            ->andReturn(true);

        $this->chatHistoryRepository
            ->shouldReceive('getlastActiveChat')
            ->once()
            ->with($user)
            ->andReturn($chatHistory);

        $this->chatSessionService->stopChatSession($user);

        $this->assertEquals(UserStatus::ACTIVE, $user->fresh()->status);
    }

    public function test_it_can_auto_close_chat_session()
    {
        $user = User::factory()->create(['status' => UserStatus::CHATTING]);
        $chatHistory = Mockery::mock(ChatHistory::class);
        $chatHistory->shouldReceive('update')
            ->once()
            ->with(Mockery::on(function ($params) {
                return isset($params['state']) && $params['state'] === ChatHistoryState::CLOSED
                    && isset($params['closed_at']);
            }))
            ->andReturn(true);

        $this->chatHistoryRepository
            ->shouldReceive('getlastActiveChat')
            ->once()
            ->with($user)
            ->andReturn($chatHistory);

        $this->chatSessionService->autoCloseChatSession($user);

        $this->assertEquals(UserStatus::ACTIVE, $user->fresh()->status);
    }
}
