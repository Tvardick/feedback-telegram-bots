<?php

namespace Tests\Unit\Services;

use App\Exceptions\UserLevelException;
use App\Models\Group;
use App\Models\GroupState;
use App\Models\User;
use App\Repositories\Contracts\ChatHistoryRepositoryInterface;
use App\Bots\FeedbackBot\Services\CustomerChatSessionService;
use App\Services\GroupManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class CustomerChatSessionServiceTest extends TestCase
{
    use RefreshDatabase;

    private CustomerChatSessionService $sessionService;
    private GroupManagementService $groupManagementService;
    private ChatHistoryRepositoryInterface $chatHistoryRepository;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->groupManagementService = Mockery::mock(GroupManagementService::class);
        $this->chatHistoryRepository = Mockery::mock(ChatHistoryRepositoryInterface::class);
        $this->sessionService = new CustomerChatSessionService(
            $this->groupManagementService,
            $this->chatHistoryRepository
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_can_find_active_session()
    {
        // Arrange
        $customer = User::factory()->create();
        $group = Group::factory()->create();
        $groupState = GroupState::factory()->create([
            'user_id' => $customer->id,
            'group_id' => $group->id,
        ]);
        $groupState->setRelation('group', $group);

        $this->groupManagementService
            ->shouldReceive('findUserActiveGroup')
            ->once()
            ->with($customer)
            ->andReturn($groupState);

        // Act
        $result = $this->sessionService->findActiveSession($customer);

        // Assert
        $this->assertEquals($groupState, $result);
    }

    public function test_it_throws_exception_when_no_active_session()
    {
        // Arrange
        $customer = User::factory()->create();

        $this->groupManagementService
            ->shouldReceive('findUserActiveGroup')
            ->once()
            ->with($customer)
            ->andThrow(new UserLevelException('Original exception'));

        // Act & Assert
        $this->expectException(UserLevelException::class);
        $this->expectExceptionMessage(__('exceptions.no_active_chat_session'));
        
        $this->sessionService->findActiveSession($customer);
    }

    public function test_it_can_update_session_activity()
    {
        // Arrange
        $customer = User::factory()->create();
        $chatHistory = Mockery::mock(\App\Models\ChatHistory::class);
        
        $this->chatHistoryRepository
            ->shouldReceive('getlastActiveChat')
            ->once()
            ->with($customer)
            ->andReturn($chatHistory);
            
        $chatHistory
            ->shouldReceive('touch')
            ->once();

        // Act
        $this->sessionService->updateSessionActivity($customer);

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }

    public function test_it_validates_session_exists()
    {
        // Arrange
        $customer = User::factory()->create();
        $group = Group::factory()->create();
        $groupState = GroupState::factory()->create([
            'user_id' => $customer->id,
            'group_id' => $group->id,
        ]);
        $groupState->setRelation('group', $group);

        $this->groupManagementService
            ->shouldReceive('findUserActiveGroup')
            ->once()
            ->with($customer)
            ->andReturn($groupState);

        // Act
        $result = $this->sessionService->validateSessionExists($customer);

        // Assert
        $this->assertTrue($result);
    }

    public function test_it_returns_false_when_session_does_not_exist()
    {
        // Arrange
        $customer = User::factory()->create();

        $this->groupManagementService
            ->shouldReceive('findUserActiveGroup')
            ->once()
            ->with($customer)
            ->andThrow(new UserLevelException('No active session'));

        // Act
        $result = $this->sessionService->validateSessionExists($customer);

        // Assert
        $this->assertFalse($result);
    }
}