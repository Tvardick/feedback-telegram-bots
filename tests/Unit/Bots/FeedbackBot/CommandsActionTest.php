<?php

namespace Tests\Unit\Bots\FeedbackBot;

use App\Bots\FeedbackBot\Actions\CommandsAction;
use App\Bots\FeedbackBot\Actions\GroupsAction;
use App\Bots\FeedbackBot\Services\ChatStatisticsService;
use App\Bots\FeedbackBot\Services\FeedbackLogService;
use App\DTO\Telegram\MessageUpdateDTO;
use App\Enums\UserRole;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\CreditService;
use App\Services\NotificationService;
use App\Services\StaffManagementService;
use App\Services\TelegramAuthService;
use App\Services\TelegramBotService;
use App\Services\TelegramKeyboardService;
use Mockery;
use Tests\TestCase;

class CommandsActionTest extends TestCase
{

    private TelegramBotService $botService;
    private TelegramAuthService $authService;
    private FeedbackLogService $logService;
    private CommandsAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Mock all required dependencies
        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $this->botService = Mockery::mock(TelegramBotService::class);
        $this->logService = Mockery::mock(FeedbackLogService::class);
        $keyboardService = Mockery::mock(TelegramKeyboardService::class);
        $groupsAction = Mockery::mock(GroupsAction::class);
        $chatStatisticsService = Mockery::mock(ChatStatisticsService::class);
        $notificationService = Mockery::mock(NotificationService::class);
        $staffManagementService = Mockery::mock(StaffManagementService::class);
        $creditService = Mockery::mock(CreditService::class);
        $this->authService = Mockery::mock(TelegramAuthService::class);
        
        // Create CommandsAction instance with all dependencies
        $this->action = new CommandsAction(
            $userRepository,
            $this->botService,
            $this->logService,
            $keyboardService,
            $groupsAction,
            $chatStatisticsService,
            $notificationService,
            $staffManagementService,
            $creditService,
            $this->authService
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_login_command_generates_auth_url_and_sends_message()
    {
        // Arrange
        $user = Mockery::mock(User::class);
        $user->shouldReceive('getAttribute')->with('telegram_chat_id')->andReturn('123456789');
        $user->shouldReceive('setAttribute')->with('telegram_chat_id', '123456789');
        $user->shouldReceive('hasAccount')->andReturn(false);
        $user->telegram_chat_id = '123456789';
        
        $authUrl = 'https://example.com/auth?token=test123';
        
        $this->authService->shouldReceive('generateAuthUrl')
            ->once()
            ->with($user->telegram_chat_id, 'feedback')
            ->andReturn($authUrl);

        $feedbackBot = Mockery::mock(\Telegram\Bot\Api::class);
        $this->botService->shouldReceive('feedbackBot')->andReturn($feedbackBot);
        
        $feedbackBot->shouldReceive('sendMessage')->atLeast()->once();
        $this->logService->shouldReceive('error')->zeroOrMoreTimes();

        $updateDTO = $this->createCommandUpdate('/login', $user->telegram_chat_id);

        // Act
        $this->action->handle($updateDTO, $user);

        // Assert - Verified by mock expectations
        $this->assertTrue(true);
    }

    public function test_login_command_handles_exceptions_gracefully()
    {
        // Arrange
        $user = Mockery::mock(User::class);
        $user->shouldReceive('getAttribute')->with('telegram_chat_id')->andReturn('123456789');
        $user->shouldReceive('setAttribute')->with('telegram_chat_id', '123456789');
        $user->shouldReceive('hasAccount')->andReturn(false);
        $user->telegram_chat_id = '123456789';

        $this->authService->shouldReceive('generateAuthUrl')
            ->once()
            ->with($user->telegram_chat_id, 'feedback')
            ->andThrow(new \Exception('Service unavailable'));

        $this->logService->shouldReceive('error')
            ->once()
            ->with(Mockery::type(\Exception::class), Mockery::any(), $user);

        $feedbackBot = Mockery::mock(\Telegram\Bot\Api::class);
        $this->botService->shouldReceive('feedbackBot')->andReturn($feedbackBot);
        
        $feedbackBot->shouldReceive('sendMessage')
            ->once()
            ->with(Mockery::on(function ($params) use ($user) {
                return $params['chat_id'] === $user->telegram_chat_id
                    && str_contains($params['text'], 'Виникла помилка');
            }));

        $updateDTO = $this->createCommandUpdate('/login', $user->telegram_chat_id);

        // Act
        $this->action->handle($updateDTO, $user);

        // Assert - Verified by mock expectations
        $this->assertTrue(true);
    }

    public function test_login_command_shows_already_authenticated_message_for_authenticated_users()
    {
        // Arrange
        $user = Mockery::mock(User::class);
        $user->shouldReceive('getAttribute')->with('telegram_chat_id')->andReturn('123456789');
        $user->shouldReceive('setAttribute')->with('telegram_chat_id', '123456789');
        $user->shouldReceive('hasAccount')->andReturn(true);
        $user->telegram_chat_id = '123456789';

        $feedbackBot = Mockery::mock(\Telegram\Bot\Api::class);
        $this->botService->shouldReceive('feedbackBot')->andReturn($feedbackBot);
        
        $feedbackBot->shouldReceive('sendMessage')
            ->once()
            ->with(Mockery::on(function ($params) use ($user) {
                return $params['chat_id'] === $user->telegram_chat_id
                    && str_contains($params['text'], 'Ви вже автентифіковані')
                    && $params['parse_mode'] === 'Markdown'
                    && !isset($params['reply_markup']);
            }));

        $this->authService->shouldReceive('generateAuthUrl')->never();

        $updateDTO = $this->createCommandUpdate('/login', $user->telegram_chat_id);

        // Act
        $this->action->handle($updateDTO, $user);

        // Assert - Verified by mock expectations
        $this->assertTrue(true);
    }

    public function test_balance_command_redirects_to_login_for_users_without_account()
    {
        // Arrange
        $userWithoutAccount = Mockery::mock(User::class);
        $userWithoutAccount->shouldReceive('getAttribute')->with('telegram_chat_id')->andReturn('987654321');
        $userWithoutAccount->shouldReceive('setAttribute')->with('telegram_chat_id', '987654321');
        $userWithoutAccount->telegram_chat_id = '987654321';
        $userWithoutAccount->shouldReceive('hasAccount')->andReturn(false);

        $authUrl = 'https://example.com/auth?token=test456';
        
        $this->authService->shouldReceive('generateAuthUrl')
            ->once()
            ->with($userWithoutAccount->telegram_chat_id, 'feedback')
            ->andReturn($authUrl);

        $feedbackBot = Mockery::mock(\Telegram\Bot\Api::class);
        $this->botService->shouldReceive('feedbackBot')->andReturn($feedbackBot);
        
        $feedbackBot->shouldReceive('sendMessage')
            ->once()
            ->with(Mockery::on(function ($params) use ($userWithoutAccount) {
                return $params['chat_id'] === $userWithoutAccount->telegram_chat_id
                    && str_contains($params['text'], 'Вхід в особистий кабінет');
            }));

        $updateDTO = $this->createCommandUpdate('/balance', $userWithoutAccount->telegram_chat_id);

        // Act
        $this->action->handle($updateDTO, $userWithoutAccount);

        // Assert - Verified by mock expectations
        $this->assertTrue(true);
    }

    public function test_balance_command_fetches_and_displays_balance_for_authenticated_user()
    {
        // Arrange
        $user = Mockery::mock(User::class);
        $user->shouldReceive('getAttribute')->with('telegram_chat_id')->andReturn('123456789');
        $user->shouldReceive('setAttribute')->with('telegram_chat_id', '123456789');
        $user->telegram_chat_id = '123456789';
        $user->shouldReceive('hasAccount')->andReturn(true);

        $balanceData = ['balance' => '150.50'];
        
        $this->authService->shouldReceive('getUserBalance')
            ->once()
            ->with($user->telegram_chat_id)
            ->andReturn($balanceData);

        $feedbackBot = Mockery::mock(\Telegram\Bot\Api::class);
        $this->botService->shouldReceive('feedbackBot')->andReturn($feedbackBot);
        
        $feedbackBot->shouldReceive('sendMessage')
            ->once()
            ->with(Mockery::on(function ($params) use ($user) {
                return $params['chat_id'] === $user->telegram_chat_id
                    && str_contains($params['text'], 'Ваш баланс')
                    && str_contains($params['text'], '150.50 грн')
                    && $params['parse_mode'] === 'Markdown';
            }));

        $updateDTO = $this->createCommandUpdate('/balance', $user->telegram_chat_id);

        // Act
        $this->action->handle($updateDTO, $user);

        // Assert - Verified by mock expectations
        $this->assertTrue(true);
    }

    public function test_balance_command_handles_auth_error_response()
    {
        // Arrange
        $user = Mockery::mock(User::class);
        $user->shouldReceive('getAttribute')->with('telegram_chat_id')->andReturn('123456789');
        $user->shouldReceive('setAttribute')->with('telegram_chat_id', '123456789');
        $user->telegram_chat_id = '123456789';
        $user->shouldReceive('hasAccount')->andReturn(true);

        $errorResponse = ['error' => 'Authentication required'];
        
        $this->authService->shouldReceive('getUserBalance')
            ->once()
            ->with($user->telegram_chat_id)
            ->andReturn($errorResponse);

        $feedbackBot = Mockery::mock(\Telegram\Bot\Api::class);
        $this->botService->shouldReceive('feedbackBot')->andReturn($feedbackBot);
        
        $feedbackBot->shouldReceive('sendMessage')
            ->once()
            ->with(Mockery::on(function ($params) use ($user) {
                return $params['chat_id'] === $user->telegram_chat_id
                    && str_contains($params['text'], 'потрібна аутентифікація')
                    && str_contains($params['text'], '/login');
            }));

        $updateDTO = $this->createCommandUpdate('/balance', $user->telegram_chat_id);

        // Act
        $this->action->handle($updateDTO, $user);

        // Assert - Verified by mock expectations
        $this->assertTrue(true);
    }

    public function test_balance_command_handles_exceptions_gracefully()
    {
        // Arrange
        $user = Mockery::mock(User::class);
        $user->shouldReceive('getAttribute')->with('telegram_chat_id')->andReturn('123456789');
        $user->shouldReceive('setAttribute')->with('telegram_chat_id', '123456789');
        $user->telegram_chat_id = '123456789';
        $user->shouldReceive('hasAccount')->andReturn(true);

        $this->authService->shouldReceive('getUserBalance')
            ->once()
            ->andThrow(new \Exception('API connection failed'));

        $this->logService->shouldReceive('error')
            ->once()
            ->with(Mockery::type(\Exception::class), Mockery::any(), $user);

        $feedbackBot = Mockery::mock(\Telegram\Bot\Api::class);
        $this->botService->shouldReceive('feedbackBot')->andReturn($feedbackBot);
        
        $feedbackBot->shouldReceive('sendMessage')
            ->once()
            ->with(Mockery::on(function ($params) use ($user) {
                return $params['chat_id'] === $user->telegram_chat_id
                    && str_contains($params['text'], 'Не вдалося отримати інформацію про баланс');
            }));

        $updateDTO = $this->createCommandUpdate('/balance', $user->telegram_chat_id);

        // Act
        $this->action->handle($updateDTO, $user);

        // Assert - Verified by mock expectations
        $this->assertTrue(true);
    }

    /**
     * Helper method to create MessageUpdateDTO for commands
     */
    private function createCommandUpdate(string $command, string $chatId): MessageUpdateDTO
    {
        $fromUser = new \App\DTO\Telegram\TelegramUserDTO(
            id: intval($chatId),
            first_name: 'Test User',
            username: 'testuser'
        );
        
        return new MessageUpdateDTO(
            update_id: 12345,
            from: $fromUser,
            chat_id: intval($chatId),
            message_id: 1,
            text: $command
        );
    }
}