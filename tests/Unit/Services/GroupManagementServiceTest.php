<?php

namespace Tests\Unit\Services;

use App\Enums\GroupStatus;
use App\Exceptions\UserLevelException;
use App\Models\Group;
use App\Models\GroupState;
use App\Models\User;
use App\Repositories\Contracts\GroupStateRepositoryInterface;
use App\Services\GroupManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class GroupManagementServiceTest extends TestCase
{
    use RefreshDatabase;

    private GroupManagementService $groupManagementService;

    private GroupStateRepositoryInterface $groupStateRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->groupStateRepository = Mockery::mock(GroupStateRepositoryInterface::class);
        $this->groupManagementService = new GroupManagementService($this->groupStateRepository);

    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_can_assign_user_to_free_group()
    {
        $user = User::factory()->create();
        $group = Group::factory()->create();
        $freeGroupState = GroupState::factory()->create([
            'group_id' => $group->id,
            'state' => GroupStatus::FREE,
            'user_id' => null,
        ]);
        $busyGroupState = GroupState::factory()->create([
            'group_id' => $group->id,
            'state' => GroupStatus::BUSY,
            'user_id' => $user->id,
        ]);

        $this->groupStateRepository
            ->shouldReceive('findActiveGroupByUserId')
            ->once()
            ->with($user->id)
            ->andReturn(null);

        $this->groupStateRepository
            ->shouldReceive('findFreeGroup')
            ->once()
            ->andReturn($freeGroupState);

        $this->groupStateRepository
            ->shouldReceive('setGroupBusy')
            ->once()
            ->with($freeGroupState, $user)
            ->andReturn($busyGroupState);

        $result = $this->groupManagementService->assignUserToFreeGroup($user);

        $this->assertEquals($busyGroupState, $result);
        $this->assertEquals(GroupStatus::BUSY, $result->state);
        $this->assertEquals($user->id, $result->user_id);
    }

    public function test_it_throws_exception_when_user_already_busy()
    {
        $user = User::factory()->create();
        $group = Group::factory()->create();
        $busyGroupState = GroupState::factory()->create([
            'group_id' => $group->id,
            'state' => GroupStatus::BUSY,
            'user_id' => $user->id,
        ]);

        $this->groupStateRepository
            ->shouldReceive('findByUser')
            ->once()
            ->with($user)
            ->andReturn($busyGroupState);

        $this->expectException(UserLevelException::class);
        $this->groupManagementService->assignUserToFreeGroup($user);
    }

    public function test_it_throws_exception_when_no_free_group_available()
    {
        $user = User::factory()->create();

        $this->groupStateRepository
            ->shouldReceive('findByUser')
            ->once()
            ->with($user)
            ->andReturn(null);

        $this->groupStateRepository
            ->shouldReceive('findFreeGroup')
            ->once()
            ->andReturn(null);

        $this->expectException(UserLevelException::class);
        $this->groupManagementService->assignUserToFreeGroup($user);
    }

    public function test_it_can_release_user_from_group()
    {
        $user = User::factory()->create();
        $group = Group::factory()->create();
        $busyGroupState = GroupState::factory()->create([
            'group_id' => $group->id,
            'state' => GroupStatus::BUSY,
            'user_id' => $user->id,
        ]);
        $freeGroupState = GroupState::factory()->create([
            'group_id' => $group->id,
            'state' => GroupStatus::FREE,
            'user_id' => null,
        ]);

        $this->groupStateRepository
            ->shouldReceive('findByUser')
            ->once()
            ->with($user)
            ->andReturn($busyGroupState);

        $this->groupStateRepository
            ->shouldReceive('setGroupFree')
            ->once()
            ->with($busyGroupState)
            ->andReturn($freeGroupState);

        $result = $this->groupManagementService->releaseUserFromGroup($user);

        $this->assertEquals($freeGroupState, $result);
        $this->assertEquals(GroupStatus::FREE, $result->state);
        $this->assertNull($result->user_id);
    }

    public function test_it_throws_exception_when_user_has_no_active_group()
    {
        $user = User::factory()->create();

        $this->groupStateRepository
            ->shouldReceive('findByUser')
            ->once()
            ->with($user)
            ->andReturn(null);

        $this->expectException(UserLevelException::class);
        $this->groupManagementService->findUserActiveGroup($user);
    }

    public function test_it_can_find_free_group()
    {
        $group = Group::factory()->create();
        $freeGroupState = GroupState::factory()->create([
            'group_id' => $group->id,
            'state' => GroupStatus::FREE,
        ]);

        $this->groupStateRepository
            ->shouldReceive('findFreeGroup')
            ->once()
            ->andReturn($freeGroupState);

        $result = $this->groupManagementService->findFreeGroup();

        $this->assertEquals($freeGroupState, $result);
    }

    public function test_it_can_find_user_active_group()
    {
        $user = User::factory()->create();
        $group = Group::factory()->create();
        $busyGroupState = GroupState::factory()->create([
            'group_id' => $group->id,
            'state' => GroupStatus::BUSY,
            'user_id' => $user->id,
        ]);

        $this->groupStateRepository
            ->shouldReceive('findByUser')
            ->once()
            ->with($user)
            ->andReturn($busyGroupState);

        $result = $this->groupManagementService->findUserActiveGroup($user);

        $this->assertEquals($busyGroupState, $result);
    }
}
