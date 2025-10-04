<?php

namespace Tests\Feature;

use App\Bots\FeedbackBot\Actions\CommandsAction;
use App\DTO\Telegram\MessageUpdateDTO;
use App\Enums\UserRole;
use App\Exceptions\UserLevelException;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeedbackBotCommandsTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function feedback_bot_should_fail_for_login_command_until_implemented()
    {
        // Arrange - Create test user
        $user = User::factory()->create([
            'telegram_chat_id' => '123456789',
            'role' => UserRole::CUSTOMER,
            'has_account' => false,
        ]);
        
        $commandsAction = $this->app->make(CommandsAction::class);
        $updateDTO = $this->createCommandUpdate('/login');
        
        // Act & Assert - Should throw exception for unknown command
        $this->expectException(UserLevelException::class);
        $commandsAction->handle($updateDTO, $user);
    }

    /** @test */
    public function feedback_bot_should_fail_for_balance_command_until_implemented()
    {
        // Arrange
        $user = User::factory()->create([
            'telegram_chat_id' => '123456789',
            'role' => UserRole::CUSTOMER,
            'has_account' => false,
        ]);
        
        $commandsAction = $this->app->make(CommandsAction::class);
        $updateDTO = $this->createCommandUpdate('/balance');
        
        // Act & Assert - Should throw exception for unknown command
        $this->expectException(UserLevelException::class);
        $commandsAction->handle($updateDTO, $user);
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