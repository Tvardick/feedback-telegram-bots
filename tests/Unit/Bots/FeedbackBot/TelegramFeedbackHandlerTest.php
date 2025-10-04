<?php

namespace Tests\Unit\Bots\FeedbackBot;

use App\Bots\FeedbackBot\Actions\CallBackAction;
use App\Bots\FeedbackBot\Actions\ChattingAction;
use App\Bots\FeedbackBot\Actions\CommandsAction;
use App\Bots\FeedbackBot\Actions\EditedMessageAction;
use App\Bots\FeedbackBot\Actions\GroupSupportAction;
use App\Bots\FeedbackBot\Services\AutocloseChatService;
use App\Bots\FeedbackBot\Services\FeedbackLogService;
use App\Bots\FeedbackBot\TelegramFeedbackHandler;
use App\Contracts\TelegramActionInterface;
use App\DTO\Telegram\MessageUpdateDTO;
use App\DTO\Telegram\TelegramUpdateDTO;
use App\Enums\UserRole;
use App\Factories\Telegram\TelegramUpdateDTOFactory;
use App\Http\Requests\TelegramFeedbackRequest;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\TelegramBotService;
use App\Services\TelegramValidationService;
use Mockery;
use Tests\TestCase;

class TelegramFeedbackHandlerTest extends TestCase
{
    private TelegramFeedbackHandler $handler;

    private TelegramBotService $botService;

    private UserRepositoryInterface $userRepository;

    private TelegramUpdateDTOFactory $dtoFactory;

    private FeedbackLogService $logService;

    private TelegramValidationService $validation;

    private AutocloseChatService $autoCloseService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->botService = Mockery::mock(TelegramBotService::class);
        $this->userRepository = Mockery::mock(UserRepositoryInterface::class);
        $this->dtoFactory = Mockery::mock(TelegramUpdateDTOFactory::class);
        $this->logService = Mockery::mock(FeedbackLogService::class);
        $this->validation = Mockery::mock(TelegramValidationService::class);
        $this->autoCloseService = Mockery::mock(AutocloseChatService::class);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_handler_initializes_with_valid_telegram_action_interfaces()
    {
        // Arrange
        $actions = [
            Mockery::mock(CommandsAction::class, TelegramActionInterface::class),
            Mockery::mock(CallBackAction::class, TelegramActionInterface::class),
            Mockery::mock(ChattingAction::class, TelegramActionInterface::class),
            Mockery::mock(EditedMessageAction::class, TelegramActionInterface::class),
            Mockery::mock(GroupSupportAction::class, TelegramActionInterface::class),
        ];

        // Act
        $handler = new TelegramFeedbackHandler(
            $this->botService,
            $this->userRepository,
            $this->dtoFactory,
            $this->logService,
            $this->validation,
            $this->autoCloseService,
            $actions
        );

        // Assert - Should not throw any exceptions
        $this->assertInstanceOf(TelegramFeedbackHandler::class, $handler);
    }

    public function test_handler_processes_actions_with_correct_interface_validation()
    {
        // Arrange
        $mockAction = Mockery::mock(CommandsAction::class, TelegramActionInterface::class);
        $mockAction->shouldReceive('canHandle')->andReturn(true);
        $mockAction->shouldReceive('handle')->once();

        $actions = [$mockAction];

        $handler = new TelegramFeedbackHandler(
            $this->botService,
            $this->userRepository,
            $this->dtoFactory,
            $this->logService,
            $this->validation,
            $this->autoCloseService,
            $actions
        );

        $request = Mockery::mock(TelegramFeedbackRequest::class);
        
        // Create proper DTOs
        $fromUser = new \App\DTO\Telegram\TelegramUserDTO(
            id: 123456,
            first_name: 'Test',
            username: 'testuser'
        );
        
        $dto = new MessageUpdateDTO(
            update_id: 12345,
            from: $fromUser,
            chat_id: 123456,
            message_id: 1,
            text: '/balance'
        );
        
        $user = User::factory()->make(['role' => UserRole::CUSTOMER]);

        $this->dtoFactory->shouldReceive('createFromRequest')->with($request)->andReturn($dto);
        $this->userRepository->shouldReceive('findOrCreateByTelegramId')->with(123456, $fromUser)->andReturn($user);
        $this->logService->shouldReceive('info')->with($dto, $user);
        $this->validation->shouldReceive('validateUserAccess')->with($user);
        $this->validation->shouldReceive('validateWorkingHours');
        $this->validation->shouldReceive('validateAccessByRole')->with($dto, $user);
        $this->autoCloseService->shouldReceive('processTimeoutChats');

        // Act - Should not throw AssertionError
        $handler->handle($request);

        // Assert - The action should have been called
        $this->assertTrue(true); // If we reach here, no AssertionError was thrown
    }

    public function test_handler_throws_assertion_error_for_invalid_action_interface()
    {
        // Arrange - Create an action that doesn't implement TelegramActionInterface
        $invalidAction = new class {
            public function canHandle($dto): bool
            {
                return true;
            }

            public function handle($dto, $user): void
            {
                // Do nothing
            }
        };

        $actions = [$invalidAction];

        $handler = new TelegramFeedbackHandler(
            $this->botService,
            $this->userRepository,
            $this->dtoFactory,
            $this->logService,
            $this->validation,
            $this->autoCloseService,
            $actions
        );

        $request = Mockery::mock(TelegramFeedbackRequest::class);
        
        // Create proper DTOs
        $fromUser = new \App\DTO\Telegram\TelegramUserDTO(
            id: 123456,
            first_name: 'Test',
            username: 'testuser'
        );
        
        $dto = new MessageUpdateDTO(
            update_id: 12345,
            from: $fromUser,
            chat_id: 123456,
            message_id: 1,
            text: '/balance'
        );
        
        $user = User::factory()->make(['role' => UserRole::CUSTOMER]);

        $this->dtoFactory->shouldReceive('createFromRequest')->with($request)->andReturn($dto);
        $this->userRepository->shouldReceive('findOrCreateByTelegramId')->with(123456, $fromUser)->andReturn($user);
        $this->logService->shouldReceive('info')->with($dto, $user);
        $this->validation->shouldReceive('validateUserAccess')->with($user);
        $this->validation->shouldReceive('validateWorkingHours');
        $this->validation->shouldReceive('validateAccessByRole')->with($dto, $user);
        $this->autoCloseService->shouldReceive('processTimeoutChats');

        // Act & Assert
        $this->expectException(\AssertionError::class);
        $this->expectExceptionMessage('Action must implement TelegramActionInterface');

        $handler->handle($request);
    }

    public function test_real_action_classes_implement_telegram_action_interface()
    {
        // Arrange - Test with real Action classes (via service container)
        $actions = [
            app(CommandsAction::class),
            app(CallBackAction::class),
            app(ChattingAction::class),
            app(EditedMessageAction::class),
            app(GroupSupportAction::class),
        ];

        // Act & Assert
        foreach ($actions as $action) {
            $this->assertInstanceOf(TelegramActionInterface::class, $action, 
                'Action class ' . get_class($action) . ' must implement TelegramActionInterface');
        }
    }

    public function test_service_provider_creates_handler_with_valid_actions()
    {
        // Arrange & Act - Get handler from service container (tests real configuration)
        $handler = app(TelegramFeedbackHandler::class);

        // Assert - Should be created without exceptions
        $this->assertInstanceOf(TelegramFeedbackHandler::class, $handler);

        // Use reflection to access private actions property
        $reflection = new \ReflectionClass($handler);
        $actionsProperty = $reflection->getProperty('actions');
        $actionsProperty->setAccessible(true);
        $actions = $actionsProperty->getValue($handler);

        // Verify each action implements the interface
        foreach ($actions as $action) {
            $this->assertInstanceOf(TelegramActionInterface::class, $action,
                'Action class ' . get_class($action) . ' from ServiceProvider must implement TelegramActionInterface');
        }
    }

    public function test_handler_can_process_balance_command_without_assertion_error()
    {
        // Arrange - Create a balance command request
        $mockAction = Mockery::mock(CommandsAction::class, TelegramActionInterface::class);
        $mockAction->shouldReceive('canHandle')->andReturn(true);
        $mockAction->shouldReceive('handle')->once();

        $actions = [$mockAction];

        $handler = new TelegramFeedbackHandler(
            $this->botService,
            $this->userRepository,
            $this->dtoFactory,
            $this->logService,
            $this->validation,
            $this->autoCloseService,
            $actions
        );

        // Mock a balance command request
        $request = Mockery::mock(TelegramFeedbackRequest::class);
        
        // Create proper DTOs
        $fromUser = new \App\DTO\Telegram\TelegramUserDTO(
            id: 123456,
            first_name: 'Test',
            username: 'testuser'
        );
        
        $dto = new MessageUpdateDTO(
            update_id: 12345,
            from: $fromUser,
            chat_id: 123456,
            message_id: 1,
            text: '/balance'
        );
        
        $user = User::factory()->make(['role' => UserRole::CUSTOMER]);

        $this->dtoFactory->shouldReceive('createFromRequest')->with($request)->andReturn($dto);
        $this->userRepository->shouldReceive('findOrCreateByTelegramId')->with(123456, $fromUser)->andReturn($user);
        $this->logService->shouldReceive('info')->with($dto, $user);
        $this->validation->shouldReceive('validateUserAccess')->with($user);
        $this->validation->shouldReceive('validateWorkingHours');
        $this->validation->shouldReceive('validateAccessByRole')->with($dto, $user);
        $this->autoCloseService->shouldReceive('processTimeoutChats');

        // Act - Should not throw AssertionError for /balance command
        $handler->handle($request);

        // Assert - If we reach here, the handler processed successfully
        $this->assertTrue(true);
    }
}