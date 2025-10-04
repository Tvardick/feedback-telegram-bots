<?php

namespace Tests\Unit\Services;

use App\Exceptions\AppLevelException;
use App\Exceptions\UserLevelException;
use App\Models\Group;
use App\Models\GroupState;
use App\Models\User;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Repositories\Contracts\GroupStateRepositoryInterface;
use App\Bots\FeedbackBot\Services\GroupContextService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class GroupContextServiceTest extends TestCase
{
    use RefreshDatabase;

    private GroupContextService $groupContextService;
    private GroupRepositoryInterface $groupRepository;
    private GroupStateRepositoryInterface $groupStateRepository;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->groupRepository = Mockery::mock(GroupRepositoryInterface::class);
        $this->groupStateRepository = Mockery::mock(GroupStateRepositoryInterface::class);
        
        $this->groupContextService = new GroupContextService(
            $this->groupRepository,
            $this->groupStateRepository
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_can_find_group_by_telegram_chat_id()
    {
        // Arrange
        $group = Group::factory()->make(['chat_id' => '-100123456789']);
        
        $this->groupRepository
            ->shouldReceive('findByTelegramChatId')
            ->once()
            ->with(-100123456789)
            ->andReturn($group);

        // Act
        $result = $this->groupContextService->findGroupByTelegramChatId(-100123456789, 12345);

        // Assert
        $this->assertEquals($group, $result);
    }

    public function test_it_throws_exception_when_group_chat_id_equals_user_chat_id()
    {
        // Act & Assert
        $this->expectException(UserLevelException::class);
        $this->expectExceptionMessage(__('exceptions.do_not_write_to_yourself'));
        
        $this->groupContextService->findGroupByTelegramChatId(12345, 12345);
    }

    public function test_it_throws_exception_when_group_not_found()
    {
        // Arrange
        $this->groupRepository
            ->shouldReceive('findByTelegramChatId')
            ->once()
            ->with(-100123456789)
            ->andReturn(null);

        // Act & Assert
        $this->expectException(AppLevelException::class);
        $this->expectExceptionMessage(__('exceptions.group_not_found'));
        
        $this->groupContextService->findGroupByTelegramChatId(-100123456789, 12345);
    }

    public function test_it_can_get_active_group_state()
    {
        // Arrange
        $group = Group::factory()->make(['id' => 1]);
        $user = User::factory()->make();
        $groupState = GroupState::factory()->make([
            'group_id' => $group->id,
            'user_id' => $user->id,
        ]);
        $groupState->setRelation('user', $user);
        
        $this->groupStateRepository
            ->shouldReceive('getActiveByGroupId')
            ->once()
            ->with(1)
            ->andReturn($groupState);

        // Act
        $result = $this->groupContextService->getActiveGroupState($group);

        // Assert
        $this->assertEquals($groupState, $result);
    }

    public function test_it_throws_exception_when_group_state_not_found()
    {
        // Arrange
        $group = Group::factory()->make(['id' => 1]);
        
        $this->groupStateRepository
            ->shouldReceive('getActiveByGroupId')
            ->once()
            ->with(1)
            ->andReturn(null);

        // Act & Assert
        $this->expectException(AppLevelException::class);
        $this->expectExceptionMessage(__('exceptions.group_state_not_found'));
        
        $this->groupContextService->getActiveGroupState($group);
    }

    public function test_it_throws_exception_when_no_active_customer()
    {
        // Arrange
        $group = Group::factory()->make(['id' => 1]);
        $groupState = GroupState::factory()->make([
            'group_id' => $group->id,
            'user_id' => null,
        ]);
        $groupState->setRelation('user', null);
        
        $this->groupStateRepository
            ->shouldReceive('getActiveByGroupId')
            ->once()
            ->with(1)
            ->andReturn($groupState);

        // Act & Assert
        $this->expectException(AppLevelException::class);
        $this->expectExceptionMessage(__('exceptions.no_active_customer'));
        
        $this->groupContextService->getActiveGroupState($group);
    }

    public function test_it_can_get_customer_from_group_state()
    {
        // Arrange
        $user = User::factory()->make();
        $groupState = GroupState::factory()->make(['user_id' => $user->id]);
        $groupState->setRelation('user', $user);

        // Act
        $result = $this->groupContextService->getCustomerFromGroupState($groupState);

        // Assert
        $this->assertEquals($user, $result);
    }

    public function test_it_validates_support_can_respond()
    {
        // Arrange
        $supportUser = User::factory()->make([
            'role' => \App\Enums\UserRole::SUPPORT
        ]);
        
        $group = Group::factory()->make();

        // Act & Assert - should not throw exception
        $this->groupContextService->validateSupportCanRespond($supportUser, $group);
        $this->assertTrue(true);
    }

    public function test_it_throws_exception_when_user_is_not_support()
    {
        // Arrange
        $user = User::factory()->make([
            'role' => \App\Enums\UserRole::CUSTOMER
        ]);
        
        $group = Group::factory()->make();

        // Act & Assert
        $this->expectException(UserLevelException::class);
        $this->expectExceptionMessage(__('exceptions.only_support_can_respond'));
        
        $this->groupContextService->validateSupportCanRespond($user, $group);
    }
}