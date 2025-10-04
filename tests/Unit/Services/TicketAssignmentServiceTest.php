<?php

namespace Tests\Unit\Services;

use App\Enums\UserRole;
use App\Models\Group;
use App\Models\User;
use App\Services\TicketAssignmentService;
use App\Services\TelegramBotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class TicketAssignmentServiceTest extends TestCase
{
    use RefreshDatabase;

    private TicketAssignmentService $ticketAssignmentService;
    private TelegramBotService $telegramBotService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->telegramBotService = Mockery::mock(TelegramBotService::class);
        $this->ticketAssignmentService = new TicketAssignmentService($this->telegramBotService);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_validates_staff_permissions_for_customer()
    {
        // Arrange
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);
        $group = Group::factory()->create();

        // Act & Assert
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage(__('messages.access_denied'));

        $this->ticketAssignmentService->assignTicketToStaff($group->id, $customer, 1);
    }

    public function test_it_validates_blocked_support_cannot_take_tickets()
    {
        // Arrange
        $support = User::factory()->create([
            'role' => UserRole::SUPPORT,
            'has_access' => false
        ]);
        $group = Group::factory()->create();

        // Act & Assert
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Ваш доступ заблокований');

        $this->ticketAssignmentService->assignTicketToStaff($group->id, $support, 1);
    }

    public function test_it_assigns_ticket_successfully_to_support()
    {
        // Arrange
        $support = User::factory()->create([
            'role' => UserRole::SUPPORT,
            'has_access' => true,
            'username' => 'test_support'
        ]);
        $group = Group::factory()->create([
            'name' => 'Test Group',
            'invite_link' => 'https://t.me/testgroup'
        ]);

        $feedbackBot = Mockery::mock(\Telegram\Bot\Api::class);
        $feedbackBot->shouldReceive('editMessageText')->once()
            ->andReturn(Mockery::mock(\Telegram\Bot\Objects\Message::class));

        $this->telegramBotService
            ->shouldReceive('feedbackBot')
            ->once()
            ->andReturn($feedbackBot);

        // Act
        $result = $this->ticketAssignmentService->assignTicketToStaff($group->id, $support, 123);

        // Assert
        $this->assertTrue($result['success']);
        $this->assertStringContainsString('test_support', $result['message']);
        $this->assertEquals($group->id, $result['group']->id);
    }

    public function test_it_assigns_ticket_successfully_to_admin()
    {
        // Arrange
        $admin = User::factory()->create([
            'role' => UserRole::ADMIN,
            'username' => 'test_admin'
        ]);
        $group = Group::factory()->create([
            'invite_link' => 'https://t.me/testgroup'
        ]);

        $feedbackBot = Mockery::mock(\Telegram\Bot\Api::class);
        $feedbackBot->shouldReceive('editMessageText')->once()
            ->andReturn(Mockery::mock(\Telegram\Bot\Objects\Message::class));

        $this->telegramBotService
            ->shouldReceive('feedbackBot')
            ->once()
            ->andReturn($feedbackBot);

        // Act
        $result = $this->ticketAssignmentService->assignTicketToStaff($group->id, $admin, 123);

        // Assert
        $this->assertTrue($result['success']);
        $this->assertStringContainsString('test_admin', $result['message']);
    }

    public function test_it_fails_when_group_not_found()
    {
        // Arrange
        $support = User::factory()->create([
            'role' => UserRole::SUPPORT,
            'has_access' => true
        ]);

        // Act
        $result = $this->ticketAssignmentService->assignTicketToStaff(999, $support, 123);

        // Assert
        $this->assertFalse($result['success']);
        $this->assertEquals('Група не знайдена', $result['message']);
        $this->assertNull($result['group']);
    }

    public function test_it_fails_when_group_has_empty_invite_link()
    {
        // Arrange
        $support = User::factory()->create([
            'role' => UserRole::SUPPORT,
            'has_access' => true
        ]);
        $group = Group::factory()->create(['invite_link' => '']);

        // Act
        $result = $this->ticketAssignmentService->assignTicketToStaff($group->id, $support, 123);

        // Assert
        $this->assertFalse($result['success']);
        $this->assertEquals('Посилання на групу недоступне', $result['message']);
        $this->assertEquals($group->id, $result['group']->id);
    }

    public function test_it_parses_group_id_from_callback()
    {
        // Act & Assert
        $this->assertEquals(1, $this->ticketAssignmentService->parseGroupIdFromCallback('get_ticket 1'));
        $this->assertEquals(2, $this->ticketAssignmentService->parseGroupIdFromCallback('get_ticket 2'));
        $this->assertNull($this->ticketAssignmentService->parseGroupIdFromCallback('get_ticket x'));
        $this->assertNull($this->ticketAssignmentService->parseGroupIdFromCallback('invalid_callback'));
    }

    public function test_it_identifies_ticket_assignment_callbacks()
    {
        // Act & Assert
        $this->assertTrue($this->ticketAssignmentService->isTicketAssignmentCallback('get_ticket 1'));
        $this->assertTrue($this->ticketAssignmentService->isTicketAssignmentCallback('get_ticket 5'));
        $this->assertFalse($this->ticketAssignmentService->isTicketAssignmentCallback('block 123'));
        $this->assertFalse($this->ticketAssignmentService->isTicketAssignmentCallback('unblock 456'));
        $this->assertFalse($this->ticketAssignmentService->isTicketAssignmentCallback('help_me'));
    }

    public function test_it_gets_assignment_statistics()
    {
        // Arrange
        Group::factory()->create(['invite_link' => 'https://t.me/group1']);
        Group::factory()->create(['invite_link' => 'https://t.me/group2']);
        Group::factory()->create(['invite_link' => '']); // Should not be counted

        // Act
        $stats = $this->ticketAssignmentService->getAssignmentStatistics();

        // Assert
        $this->assertEquals(2, $stats['available_groups']);
        $this->assertArrayHasKey('active_assignments', $stats);
    }
}