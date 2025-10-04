<?php

namespace Tests\Unit\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\TelegramBotService;
use App\Services\UserRoleService;
use Mockery;
use Tests\TestCase;

class UserRoleServiceTest extends TestCase
{

    private UserRoleService $userRoleService;
    private TelegramBotService $telegramBotService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->telegramBotService = Mockery::mock(TelegramBotService::class);
        $this->userRoleService = new UserRoleService($this->telegramBotService);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_changes_user_to_customer()
    {
        // Arrange
        $user = Mockery::mock(User::class);
        $user->shouldReceive('getAttribute')->with('role')->andReturn(UserRole::SUPPORT);
        $user->shouldReceive('getAttribute')->with('id')->andReturn(1);
        $user->shouldReceive('getAttribute')->with('telegram_chat_id')->andReturn('123456789');
        $user->shouldReceive('getAttribute')->with('username')->andReturn('testuser');
        $user->shouldReceive('update')->with(['role' => UserRole::CUSTOMER])->once()->andReturn(true);
        
        $feedbackBot = Mockery::mock(\Telegram\Bot\Api::class);
        $feedbackBot->shouldReceive('sendMessage')->once()
            ->andReturn(Mockery::mock(\Telegram\Bot\Objects\Message::class));

        $this->telegramBotService
            ->shouldReceive('feedbackBot')
            ->once()
            ->andReturn($feedbackBot);

        // Act
        $result = $this->userRoleService->changeToCustomer($user);

        // Assert
        $this->assertTrue($result['success']);
        $this->assertEquals(__('auth.role_customer'), $result['message']);
        $this->assertEquals(UserRole::SUPPORT, $result['old_role']);
        $this->assertEquals(UserRole::CUSTOMER, $result['new_role']);
    }

    public function test_it_prevents_duplicate_customer_role()
    {
        // Arrange
        $customer = Mockery::mock(User::class);
        $customer->shouldReceive('getAttribute')->with('role')->andReturn(UserRole::CUSTOMER);

        // Act
        $result = $this->userRoleService->changeToCustomer($customer);

        // Assert
        $this->assertFalse($result['success']);
        $this->assertEquals('Користувач вже має роль клієнта', $result['message']);
        $this->assertEquals(UserRole::CUSTOMER, $result['old_role']);
        $this->assertEquals(UserRole::CUSTOMER, $result['new_role']);
    }

    public function test_it_changes_user_to_support()
    {
        // Arrange
        $user = Mockery::mock(User::class);
        $user->shouldReceive('getAttribute')->with('role')->andReturn(UserRole::CUSTOMER);
        $user->shouldReceive('getAttribute')->with('id')->andReturn(1);
        $user->shouldReceive('getAttribute')->with('telegram_chat_id')->andReturn('123456789');
        $user->shouldReceive('getAttribute')->with('username')->andReturn('testuser');
        $user->shouldReceive('update')->with(['role' => UserRole::SUPPORT])->once()->andReturn(true);
        
        $feedbackBot = Mockery::mock(\Telegram\Bot\Api::class);
        $feedbackBot->shouldReceive('sendMessage')->once()
            ->andReturn(Mockery::mock(\Telegram\Bot\Objects\Message::class));

        $this->telegramBotService
            ->shouldReceive('feedbackBot')
            ->once()
            ->andReturn($feedbackBot);

        // Act
        $result = $this->userRoleService->changeToSupport($user);

        // Assert
        $this->assertTrue($result['success']);
        $this->assertEquals(__('auth.role_support'), $result['message']);
        $this->assertEquals(UserRole::CUSTOMER, $result['old_role']);
        $this->assertEquals(UserRole::SUPPORT, $result['new_role']);
    }

    public function test_it_prevents_duplicate_support_role()
    {
        // Arrange
        $support = Mockery::mock(User::class);
        $support->shouldReceive('getAttribute')->with('role')->andReturn(UserRole::SUPPORT);

        // Act
        $result = $this->userRoleService->changeToSupport($support);

        // Assert
        $this->assertFalse($result['success']);
        $this->assertEquals('Користувач вже має роль підтримки', $result['message']);
    }

    public function test_it_validates_permissions_for_role_change()
    {
        // Arrange
        $customer = Mockery::mock(User::class);
        $customer->shouldReceive('getAttribute')->with('role')->andReturn(UserRole::CUSTOMER);
        $requester = Mockery::mock(User::class);
        $requester->shouldReceive('getAttribute')->with('role')->andReturn(UserRole::CUSTOMER);

        // Act
        $result = $this->userRoleService->changeToSupport($customer, $requester);

        // Assert
        $this->assertFalse($result['success']);
        $this->assertEquals('Недостатньо прав для зміни ролі', $result['message']);
    }

    public function test_it_allows_admin_to_change_roles()
    {
        // Arrange
        $customer = Mockery::mock(User::class);
        $customer->shouldReceive('getAttribute')->with('role')->andReturn(UserRole::CUSTOMER);
        $customer->shouldReceive('getAttribute')->with('id')->andReturn(1);
        $customer->shouldReceive('getAttribute')->with('telegram_chat_id')->andReturn('123456789');
        $customer->shouldReceive('getAttribute')->with('username')->andReturn('testuser');
        $customer->shouldReceive('update')->with(['role' => UserRole::SUPPORT])->once()->andReturn(true);
        
        $admin = Mockery::mock(User::class);
        $admin->shouldReceive('getAttribute')->with('role')->andReturn(UserRole::ADMIN);
        $admin->shouldReceive('getAttribute')->with('id')->andReturn(2);
        
        $feedbackBot = Mockery::mock(\Telegram\Bot\Api::class);
        $feedbackBot->shouldReceive('sendMessage')->once()
            ->andReturn(Mockery::mock(\Telegram\Bot\Objects\Message::class));

        $this->telegramBotService
            ->shouldReceive('feedbackBot')
            ->once()
            ->andReturn($feedbackBot);

        // Act
        $result = $this->userRoleService->changeToSupport($customer, $admin);

        // Assert
        $this->assertTrue($result['success']);
    }

    public function test_it_gets_user_role_info()
    {
        // Arrange
        $support = Mockery::mock(User::class);
        $support->shouldReceive('getAttribute')->with('role')->andReturn(UserRole::SUPPORT);
        $support->shouldReceive('getAttribute')->with('has_access')->andReturn(true);

        // Act
        $info = $this->userRoleService->getUserRoleInfo($support);

        // Assert
        $this->assertEquals(UserRole::SUPPORT, $info['role']);
        $this->assertEquals('Підтримка', $info['role_name']);
        $this->assertArrayHasKey('permissions', $info);
        $this->assertFalse($info['permissions']['can_start_chat']);
        $this->assertTrue($info['permissions']['can_support_chat']);
        $this->assertFalse($info['permissions']['can_manage_staff']);
        $this->assertFalse($info['permissions']['can_change_roles']);
    }
}