<?php

namespace Tests\Unit\Actions;

use App\Bots\FeedbackBot\Actions\EditedMessageAction;
use App\DTO\Telegram\EditedMessageUpdateDTO;
use App\DTO\Telegram\MessageUpdateDTO;
use App\DTO\Telegram\TelegramUserDTO;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\EditedMessageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class EditedMessageActionTest extends TestCase
{
    use RefreshDatabase;

    private EditedMessageAction $editedMessageAction;

    private EditedMessageService $editedMessageService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->editedMessageService = Mockery::mock(EditedMessageService::class);
        $this->editedMessageAction = new EditedMessageAction($this->editedMessageService);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_can_handle_edited_message_updates()
    {
        // Arrange
        $editedMessageDTO = $this->createEditedMessageDTO();

        // Act
        $canHandle = $this->editedMessageAction->canHandle($editedMessageDTO);

        // Assert
        $this->assertTrue($canHandle);
    }

    public function test_it_cannot_handle_regular_message_updates()
    {
        // Arrange
        $messageDTO = Mockery::mock(MessageUpdateDTO::class);

        // Act
        $canHandle = $this->editedMessageAction->canHandle($messageDTO);

        // Assert
        $this->assertFalse($canHandle);
    }

    public function test_it_processes_edited_message()
    {
        // Arrange
        $user = User::factory()->create(['role' => UserRole::CUSTOMER]);
        $editedMessageDTO = $this->createEditedMessageDTO();

        $this->editedMessageService
            ->shouldReceive('processEditedMessage')
            ->once()
            ->with($editedMessageDTO, $user);

        // Act
        $this->editedMessageAction->handle($editedMessageDTO, $user);

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }

    public function test_it_handles_invalid_dto_gracefully()
    {
        // Arrange
        $user = User::factory()->create(['role' => UserRole::CUSTOMER]);
        $messageDTO = Mockery::mock(MessageUpdateDTO::class);

        $this->editedMessageService
            ->shouldNotReceive('processEditedMessage');

        // Act
        $this->editedMessageAction->handle($messageDTO, $user);

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }

    private function createEditedMessageDTO(): EditedMessageUpdateDTO
    {
        return new EditedMessageUpdateDTO(
            update_id: 123456,
            from: new TelegramUserDTO(
                id: 987654321,
                first_name: 'Test',
                username: 'testuser'
            ),
            chat_id: 12345,
            chat_type: 'private',
            message_id: 789,
            text: 'Edited message text'
        );
    }
}
