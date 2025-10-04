<?php

namespace Tests\Feature\FeedbackBot;

use App\Bots\FeedbackBot\Actions\CommandsAction;
use App\DTO\Telegram\MessageUpdateDTO;
use App\Enums\UserRole;
use App\Exceptions\UserLevelException;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommandsActionTest extends TestCase
{
    use RefreshDatabase;

    private CommandsAction $commandsAction;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test user
        $this->user = User::factory()->create([
            'telegram_chat_id' => '123456789',
            'role' => UserRole::CUSTOMER,
            'has_account' => false,
        ]);
        
        $this->commandsAction = $this->app->make(CommandsAction::class);
    }

    /** @test */
    public function it_should_fail_for_login_command_until_implemented()
    {
        // This test will fail until we implement the functionality
        $updateDTO = $this->createCommandUpdate('/login');
        
        $this->expectException(UserLevelException::class);
        $this->commandsAction->handle($updateDTO, $this->user);
    }

    /** @test */
    public function it_should_fail_for_balance_command_until_implemented()
    {
        // This test will fail until we implement the functionality
        $updateDTO = $this->createCommandUpdate('/balance');
        
        $this->expectException(UserLevelException::class);
        $this->commandsAction->handle($updateDTO, $this->user);
    }

    /**
     * Helper method to create MessageUpdateDTO for commands
     */
    private function createCommandUpdate(string $command): MessageUpdateDTO
    {
        return new MessageUpdateDTO([
            'update_id' => 12345,
            'message' => [
                'message_id' => 1,
                'date' => now()->timestamp,
                'chat' => ['id' => 123456789],
                'from' => [
                    'id' => 123456789,
                    'first_name' => 'Test User',
                    'username' => 'testuser'
                ],
                'text' => $command
            ]
        ]);
    }
}