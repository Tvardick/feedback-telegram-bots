<?php

namespace Tests\Unit\Bots\InformerBot\Actions;

use App\Actions\AuthenticationAction;
use App\Bots\InformerBot\Actions\CommandsAction;
use App\DTO\Telegram\CallbackQueryUpdateDTO;
use App\DTO\Telegram\MessageUpdateDTO;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\TelegramBotService;
use App\Services\TelegramKeyboardService;
use App\Services\TelegramLogService;
use Illuminate\Support\Facades\Log;
use Mockery;
use Tests\TestCase;

class CommandsActionTest extends TestCase
{
    private CommandsAction $action;

    private UserRepositoryInterface $userRepository;

    private TelegramBotService $botService;

    private TelegramKeyboardService $keyboardService;

    private TelegramLogService $logService;

    private AuthenticationAction $authAction;

    protected function setUp(): void
    {
        parent::setUp();

        $this->userRepository = Mockery::mock(UserRepositoryInterface::class);
        $this->botService = Mockery::mock(TelegramBotService::class);
        $this->keyboardService = Mockery::mock(TelegramKeyboardService::class);
        $this->logService = Mockery::mock(TelegramLogService::class);
        $this->authAction = Mockery::mock(AuthenticationAction::class);

        $this->action = new CommandsAction(
            $this->userRepository,
            $this->botService,
            $this->keyboardService,
            $this->logService,
            $this->authAction,
        );

        Log::spy();
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_can_handle_command_messages()
    {
        // Arrange
        $messageUpdate = Mockery::mock(MessageUpdateDTO::class);
        $messageUpdate->shouldReceive('isCommand')->andReturn(true);

        // Act
        $result = $this->action->canHandle($messageUpdate);

        // Assert
        $this->assertTrue($result);
    }

    public function test_it_cannot_handle_non_command_messages()
    {
        // Arrange
        $messageUpdate = Mockery::mock(MessageUpdateDTO::class);
        $messageUpdate->shouldReceive('isCommand')->andReturn(false);

        // Act
        $result = $this->action->canHandle($messageUpdate);

        // Assert
        $this->assertFalse($result);
    }

    public function test_it_cannot_handle_callback_queries()
    {
        // Arrange
        $callbackUpdate = Mockery::mock(CallbackQueryUpdateDTO::class);
        $callbackUpdate->shouldReceive('isCommand')->andReturn(false);

        // Act
        $result = $this->action->canHandle($callbackUpdate);

        // Assert
        $this->assertFalse($result);
    }

    public function test_it_cannot_handle_non_message_update_types()
    {
        // Arrange
        $callbackUpdate = Mockery::mock(CallbackQueryUpdateDTO::class);
        $callbackUpdate->shouldReceive('isCommand')->andReturn(false);

        // Act
        $result = $this->action->canHandle($callbackUpdate);

        // Assert
        $this->assertFalse($result);
    }

    public function test_it_handles_command_updates_and_logs_info()
    {
        // Arrange
        $messageUpdate = Mockery::mock(MessageUpdateDTO::class);
        $messageUpdate->shouldReceive('getCommand')->andReturn('start');

        $user = Mockery::mock(User::class);
        $user->shouldReceive('getAttribute')->with('telegram_chat_id')->andReturn('123456789');
        $user->shouldReceive('getAttribute')->with('id')->andReturn(1);
        $user->shouldReceive('setAttribute')->andReturn(true);
        $user->telegram_chat_id = '123456789';
        $user->id = 1;

        // Mock the services
        $this->keyboardService->shouldReceive('getButtonWithDescription')
            ->with('start', \App\Enums\BotType::INFORMER)
            ->andReturn([
                'description' => 'Start description',
                'keyboard' => ['test' => 'keyboard'],
            ]);

        $mockBot = Mockery::mock(\Telegram\Bot\Api::class);
        $mockBot->shouldReceive('sendMessage')->once();
        $this->botService->shouldReceive('informerBot')->andReturn($mockBot);

        // Act
        $this->action->handle($messageUpdate, $user);

        // Assert
        Log::shouldHaveReceived('info')
            ->with('CommandAction', [
                'updates' => $messageUpdate,
                'user' => $user,
            ])
            ->once();

        $this->assertTrue(true); // Explicit assertion
    }

    public function test_it_accepts_valid_message_update_dto_instances()
    {
        // Arrange
        $messageUpdate = Mockery::mock(MessageUpdateDTO::class);
        $messageUpdate->shouldReceive('isCommand')->andReturn(true);

        // Act & Assert
        $this->assertTrue($this->action->canHandle($messageUpdate));
        $this->assertInstanceOf(MessageUpdateDTO::class, $messageUpdate);
    }
}
