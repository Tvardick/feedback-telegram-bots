<?php

namespace Tests\Unit\Bots\InformerBot;

use App\Bots\InformerBot\InformerBotHandler;
use App\Contracts\TelegramActionInterface;
use App\DTO\Telegram\MessageUpdateDTO;
use App\DTO\Telegram\TelegramUserDTO;
use App\Exceptions\AppLevelException;
use App\Exceptions\UserLevelException;
use App\Factories\Telegram\TelegramUpdateDTOFactory;
use App\Http\Requests\TelegramInformerRequest;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\TelegramBotService;
use App\Services\TelegramValidationService;
use Illuminate\Support\Facades\Log;
use Mockery;
use Tests\TestCase;
use Telegram\Bot\Api;

class InformerBotHandlerTest extends TestCase
{
    private InformerBotHandler $handler;
    private TelegramBotService $telegramBotService;
    private UserRepositoryInterface $userRepository;
    private TelegramUpdateDTOFactory $updateDTOFactory;
    private TelegramValidationService $validationService;
    private TelegramActionInterface $mockAction;

    protected function setUp(): void
    {
        parent::setUp();

        $this->telegramBotService = Mockery::mock(TelegramBotService::class);
        $this->userRepository = Mockery::mock(UserRepositoryInterface::class);
        $this->updateDTOFactory = Mockery::mock(TelegramUpdateDTOFactory::class);
        $this->validationService = Mockery::mock(TelegramValidationService::class);
        $this->mockAction = Mockery::mock(TelegramActionInterface::class);

        $this->handler = new InformerBotHandler(
            $this->telegramBotService,
            $this->userRepository,
            $this->updateDTOFactory,
            $this->validationService,
            [$this->mockAction]
        );

        Log::spy();
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_processes_telegram_update_successfully()
    {
        // Arrange
        $request = Mockery::mock(TelegramInformerRequest::class);
        
        $fromDTO = Mockery::mock(TelegramUserDTO::class);
        $fromDTO->id = 123456789;
        
        $updateDTO = Mockery::mock(MessageUpdateDTO::class);
        $updateDTO->from = $fromDTO;
        
        $user = Mockery::mock(User::class);

        $this->updateDTOFactory->shouldReceive('createFromRequest')
            ->with($request)
            ->once()
            ->andReturn($updateDTO);

        $this->userRepository->shouldReceive('findOrCreateByTelegramId')
            ->with(123456789, $fromDTO)
            ->once()
            ->andReturn($user);

        $this->mockAction->shouldReceive('canHandle')
            ->with($updateDTO)
            ->once()
            ->andReturn(true);

        $this->mockAction->shouldReceive('handle')
            ->with($updateDTO, $user)
            ->once();

        // Act
        $this->handler->handle($request);

        // Assert
        Log::shouldHaveReceived('info')
            ->with('Received Telegram update', ['update' => $updateDTO])
            ->once();
        
        $this->assertTrue(true); // Explicit assertion
    }

    public function test_it_skips_actions_that_cannot_handle_update()
    {
        // Arrange
        $request = Mockery::mock(TelegramInformerRequest::class);
        
        $fromDTO = Mockery::mock(TelegramUserDTO::class);
        $fromDTO->id = 123456789;
        
        $updateDTO = Mockery::mock(MessageUpdateDTO::class);
        $updateDTO->from = $fromDTO;
        
        $user = Mockery::mock(User::class);

        $mockAction1 = Mockery::mock(TelegramActionInterface::class);
        $mockAction2 = Mockery::mock(TelegramActionInterface::class);

        $handler = new InformerBotHandler(
            $this->telegramBotService,
            $this->userRepository,
            $this->updateDTOFactory,
            $this->validationService,
            [$mockAction1, $mockAction2]
        );

        $this->updateDTOFactory->shouldReceive('createFromRequest')->andReturn($updateDTO);
        $this->userRepository->shouldReceive('findOrCreateByTelegramId')->andReturn($user);

        $mockAction1->shouldReceive('canHandle')->with($updateDTO)->andReturn(false);
        $mockAction1->shouldNotReceive('handle');

        $mockAction2->shouldReceive('canHandle')->with($updateDTO)->andReturn(true);
        $mockAction2->shouldReceive('handle')->with($updateDTO, $user)->once();

        // Act
        $handler->handle($request);

        // Assert - mockAction2 should be called, mockAction1 should not
        $this->assertTrue(true); // Explicit assertion
    }

    public function test_it_handles_app_level_exceptions()
    {
        // Arrange
        $request = Mockery::mock(TelegramInformerRequest::class);
        $request->shouldReceive('all')->andReturn(['test' => 'data']);
        
        $exception = new AppLevelException('Test error message');

        $this->updateDTOFactory->shouldReceive('createFromRequest')
            ->with($request)
            ->andThrow($exception);

        // Since DTO is not created, feedbackBot won't be called
        
        // Act
        $this->handler->handle($request);

        // Assert
        Log::shouldHaveReceived('error')
            ->with('Error processing Telegram update', [
                'error' => 'Test error message',
                'update' => ['test' => 'data'],
            ])
            ->once();
        
        $this->assertTrue(true); // Explicit assertion
    }

    public function test_it_handles_user_level_exceptions_and_sends_message()
    {
        // Arrange
        $request = Mockery::mock(TelegramInformerRequest::class);
        $request->shouldReceive('all')->andReturn(['test' => 'data']);
        
        $fromDTO = Mockery::mock(TelegramUserDTO::class);
        $fromDTO->id = 123456789;
        
        $updateDTO = Mockery::mock(MessageUpdateDTO::class);
        $updateDTO->from = $fromDTO;
        
        $exception = new UserLevelException('User error message');

        $this->updateDTOFactory->shouldReceive('createFromRequest')->andReturn($updateDTO);
        $this->userRepository->shouldReceive('findOrCreateByTelegramId')->andThrow($exception);

        $mockBot = Mockery::mock(Api::class);
        $mockBot->shouldReceive('sendMessage')
            ->with([
                'chat_id' => 123456789,
                'text' => 'User error message',
            ])
            ->once();

        $this->telegramBotService->shouldReceive('informerBot')
            ->once()
            ->andReturn($mockBot);

        // Act
        $this->handler->handle($request);

        // Assert
        Log::shouldHaveReceived('error')->once();
        
        $this->assertTrue(true); // Explicit assertion
    }

    public function test_it_processes_no_actions_when_none_can_handle()
    {
        // Arrange
        $request = Mockery::mock(TelegramInformerRequest::class);
        
        $fromDTO = Mockery::mock(TelegramUserDTO::class);
        $fromDTO->id = 123456789;
        
        $updateDTO = Mockery::mock(MessageUpdateDTO::class);
        $updateDTO->from = $fromDTO;
        
        $user = Mockery::mock(User::class);

        $this->updateDTOFactory->shouldReceive('createFromRequest')->andReturn($updateDTO);
        $this->userRepository->shouldReceive('findOrCreateByTelegramId')->andReturn($user);

        $this->mockAction->shouldReceive('canHandle')->with($updateDTO)->andReturn(false);
        $this->mockAction->shouldNotReceive('handle');

        // Act
        $this->handler->handle($request);

        // Assert - no exceptions should be thrown, method should complete normally
        $this->assertTrue(true);
    }
}