<?php

namespace Tests\Unit\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\StaffManagementService;
use App\Services\TelegramBotService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class StaffManagementServiceSimpleTest extends TestCase
{
    use RefreshDatabase;

    private StaffManagementService $staffManagementService;

    private TelegramBotService $telegramBotService;

    private \App\Repositories\Contracts\UserRepositoryInterface $userRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->telegramBotService = Mockery::mock(TelegramBotService::class);
        $this->userRepository = Mockery::mock(\App\Repositories\Contracts\UserRepositoryInterface::class);
        $this->staffManagementService = new StaffManagementService($this->telegramBotService, $this->userRepository);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_validates_admin_permissions()
    {
        // Arrange
        $customer = User::factory()->make(['role' => UserRole::CUSTOMER]);

        // Act & Assert
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage(__('messages.access_denied'));

        $this->staffManagementService->displayStaffAccessInterface($customer);
    }

    public function test_it_gets_active_staff_correctly()
    {
        // Arrange
        $activeStaff = new Collection([
            User::factory()->make(['role' => UserRole::SUPPORT, 'has_access' => true]),
            User::factory()->make(['role' => UserRole::SUPPORT, 'has_access' => true])
        ]);
        
        $this->userRepository
            ->shouldReceive('getSupportsWithAccess')
            ->once()
            ->andReturn($activeStaff);

        // Act
        $result = $this->staffManagementService->getActiveStaff();

        // Assert
        $this->assertInstanceOf(Collection::class, $result);
        $this->assertEquals(2, $result->count());
    }

    public function test_it_gets_blocked_staff_correctly()
    {
        // Arrange
        $blockedStaff = new Collection([
            User::factory()->make(['role' => UserRole::SUPPORT, 'has_access' => false]),
            User::factory()->make(['role' => UserRole::SUPPORT, 'has_access' => false])
        ]);
        
        $this->userRepository
            ->shouldReceive('getSupportsWithoutAccess')
            ->once()
            ->andReturn($blockedStaff);

        // Act
        $result = $this->staffManagementService->getBlockedStaff();

        // Assert
        $this->assertInstanceOf(Collection::class, $result);
        $this->assertEquals(2, $result->count());
    }

    public function test_it_creates_staff_buttons_for_blocking()
    {
        // Arrange
        $staff = User::factory()->make(['username' => 'staff1', 'telegram_chat_id' => '111']);
        $staffCollection = collect([$staff]); // Use Support Collection

        // Act
        $buttons = $this->staffManagementService->createStaffButtons($staffCollection, 'block');

        // Assert
        $this->assertIsArray($buttons);
        $this->assertCount(1, $buttons);
        $this->assertEquals('staff1❌', $buttons[0]['text']);
        $this->assertEquals('block 111', $buttons[0]['callback_data']);
    }

    public function test_it_creates_staff_buttons_for_unblocking()
    {
        // Arrange
        $staff = User::factory()->make(['username' => 'staff1', 'telegram_chat_id' => '111']);
        $staffCollection = collect([$staff]); // Use Support Collection

        // Act
        $buttons = $this->staffManagementService->createStaffButtons($staffCollection, 'unblock');

        // Assert
        $this->assertIsArray($buttons);
        $this->assertCount(1, $buttons);
        $this->assertEquals('staff1✅', $buttons[0]['text']);
        $this->assertEquals('unblock 111', $buttons[0]['callback_data']);
    }

    public function test_it_displays_interface_for_admin()
    {
        // Arrange
        $admin = User::factory()->make(['role' => UserRole::ADMIN]);
        $activeStaff = new Collection([User::factory()->make(['role' => UserRole::SUPPORT, 'has_access' => true])]);
        $blockedStaff = new Collection([]);

        $this->userRepository
            ->shouldReceive('getSupportsWithAccess')
            ->once()
            ->andReturn($activeStaff);
            
        $this->userRepository
            ->shouldReceive('getSupportsWithoutAccess')
            ->once()
            ->andReturn($blockedStaff);

        $feedbackBot = Mockery::mock(\Telegram\Bot\Api::class);
        $feedbackBot->shouldReceive('sendMessage')
            ->once()
            ->andReturn(Mockery::mock(\Telegram\Bot\Objects\Message::class));

        $this->telegramBotService
            ->shouldReceive('feedbackBot')
            ->once()
            ->andReturn($feedbackBot);

        // Act
        $results = $this->staffManagementService->displayStaffAccessInterface($admin);

        // Assert
        $this->assertIsArray($results);
        $this->assertArrayHasKey('sent_messages', $results);
        $this->assertArrayHasKey('active_staff', $results);
        $this->assertArrayHasKey('blocked_staff', $results);
    }

    public function test_it_gets_staff_statistics()
    {
        // Arrange
        $activeStaff = new Collection([User::factory()->make(['role' => UserRole::SUPPORT, 'has_access' => true])]);
        $blockedStaff = new Collection([User::factory()->make(['role' => UserRole::SUPPORT, 'has_access' => false])]);
        
        $this->userRepository
            ->shouldReceive('getSupportsWithAccess')
            ->once()
            ->andReturn($activeStaff);
            
        $this->userRepository
            ->shouldReceive('getSupportsWithoutAccess')
            ->once()
            ->andReturn($blockedStaff);

        // Act
        $stats = $this->staffManagementService->getStaffStatistics();

        // Assert
        $this->assertIsArray($stats);
        $this->assertEquals(2, $stats['total']);
        $this->assertEquals(1, $stats['active']);
        $this->assertEquals(1, $stats['blocked']);
    }

    public function test_it_validates_support_user_cannot_access()
    {
        // Arrange
        $support = User::factory()->make(['role' => UserRole::SUPPORT]);

        // Act & Assert
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage(__('messages.access_denied'));

        $this->staffManagementService->displayStaffAccessInterface($support);
    }

    public function test_it_blocks_staff_member_successfully()
    {
        // Arrange
        $admin = User::factory()->make(['role' => UserRole::ADMIN]);
        $staff = Mockery::mock(User::class);

        $staff->shouldReceive('getAttribute')->with('role')->andReturn(UserRole::SUPPORT);
        $staff->shouldReceive('getAttribute')->with('username')->andReturn('testuser');
        $staff->shouldReceive('getAttribute')->with('id')->andReturn(1);
        $staff->shouldReceive('update')->with(['has_access' => false])->once()->andReturn(true);
        
        $this->userRepository
            ->shouldReceive('findByTelegramId')
            ->with(123456789)
            ->once()
            ->andReturn($staff);

        $feedbackBot = Mockery::mock(\Telegram\Bot\Api::class);
        $feedbackBot->shouldReceive('deleteMessage')->once();
        $feedbackBot->shouldReceive('sendMessage')->once()
            ->andReturn(Mockery::mock(\Telegram\Bot\Objects\Message::class));

        $this->telegramBotService
            ->shouldReceive('feedbackBot')
            ->twice()
            ->andReturn($feedbackBot);

        // Act
        $result = $this->staffManagementService->blockStaffMember('123456789', $admin, 1);

        // Assert
        $this->assertTrue($result['success']);
        $this->assertStringContainsString('заблокований', $result['message']);
        $this->assertEquals($staff->id, $result['user']->id);
    }

    public function test_it_unblocks_staff_member_successfully()
    {
        // Arrange
        $admin = User::factory()->make(['role' => UserRole::ADMIN]);
        $staff = Mockery::mock(User::class);

        $staff->shouldReceive('getAttribute')->with('role')->andReturn(UserRole::SUPPORT);
        $staff->shouldReceive('getAttribute')->with('username')->andReturn('testuser');
        $staff->shouldReceive('getAttribute')->with('id')->andReturn(1);
        $staff->shouldReceive('update')->with(['has_access' => true])->once()->andReturn(true);
        
        $this->userRepository
            ->shouldReceive('findByTelegramId')
            ->with(123456789)
            ->once()
            ->andReturn($staff);

        $feedbackBot = Mockery::mock(\Telegram\Bot\Api::class);
        $feedbackBot->shouldReceive('deleteMessage')->once();
        $feedbackBot->shouldReceive('sendMessage')->once()
            ->andReturn(Mockery::mock(\Telegram\Bot\Objects\Message::class));

        $this->telegramBotService
            ->shouldReceive('feedbackBot')
            ->twice()
            ->andReturn($feedbackBot);

        // Act
        $result = $this->staffManagementService->unblockStaffMember('123456789', $admin, 1);

        // Assert
        $this->assertTrue($result['success']);
        $this->assertStringContainsString('розблокований', $result['message']);
        $this->assertEquals($staff->id, $result['user']->id);
    }

    public function test_it_fails_when_user_not_found()
    {
        // Arrange
        $admin = User::factory()->make(['role' => UserRole::ADMIN]);
        
        $this->userRepository
            ->shouldReceive('findByTelegramId')
            ->with(0) // nonexistent as int
            ->once()
            ->andReturn(null);

        // Act
        $result = $this->staffManagementService->blockStaffMember('0', $admin, 1);

        // Assert
        $this->assertFalse($result['success']);
        $this->assertEquals('Користувача не знайдено', $result['message']);
        $this->assertNull($result['user']);
    }

    public function test_it_fails_when_user_is_not_support()
    {
        // Arrange
        $admin = User::factory()->make(['role' => UserRole::ADMIN]);
        $customer = Mockery::mock(User::class);
        $customer->shouldReceive('getAttribute')->with('role')->andReturn(UserRole::CUSTOMER);
        $customer->shouldReceive('getAttribute')->with('id')->andReturn(1);
        
        $this->userRepository
            ->shouldReceive('findByTelegramId')
            ->with('123456789')
            ->once()
            ->andReturn($customer);

        // Act
        $result = $this->staffManagementService->blockStaffMember('123456789', $admin, 1);

        // Assert
        $this->assertFalse($result['success']);
        $this->assertEquals('Користувач не є співробітником підтримки', $result['message']);
        $this->assertEquals($customer->id, $result['user']->id);
    }
}
