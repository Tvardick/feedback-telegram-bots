<?php

namespace Tests\Unit\Bots\InformerBot\Actions;

use App\Actions\AuthenticationAction;
use App\Bots\InformerBot\Actions\CallBackAction;
use App\DTO\Telegram\CallbackQueryUpdateDTO;
use App\DTO\Telegram\MessageUpdateDTO;
use App\Models\User;
use App\Repositories\Contracts\PaymentReminderRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\AuthMessageBuilderService;
use App\Services\BillingApiFacade;
use App\Services\CreditService;
use App\Services\LogoutService;
use App\Services\PaymentReminderNotificationService;
use App\Services\TelegramAuthService;
use App\Services\TelegramBotService;
use App\Services\TelegramCustomKeyboardService;
use App\Services\TelegramKeyboardService;
use App\Services\TelegramLogService;
use Illuminate\Support\Facades\Log;
use Mockery;
use Tests\TestCase;

class CallBackActionTest extends TestCase
{
    private CallBackAction $action;

    private UserRepositoryInterface $userRepository;

    private TelegramKeyboardService $keyboardService;

    private TelegramLogService $logService;

    private TelegramBotService $botService;

    protected function setUp(): void
    {
        parent::setUp();

        // Mock all required dependencies
        $this->userRepository = Mockery::mock(UserRepositoryInterface::class);
        $this->botService = Mockery::mock(TelegramBotService::class);
        $this->keyboardService = Mockery::mock(TelegramKeyboardService::class);
        $this->logService = Mockery::mock(TelegramLogService::class);
        $authAction = Mockery::mock(AuthenticationAction::class);
        $authService = Mockery::mock(TelegramAuthService::class);
        $messageBuilder = Mockery::mock(AuthMessageBuilderService::class);
        $creditService = Mockery::mock(CreditService::class);
        $logoutService = Mockery::mock(LogoutService::class);
        $billingFacade = Mockery::mock(BillingApiFacade::class);
        $paymentReminderRepository = Mockery::mock(PaymentReminderRepositoryInterface::class);
        $customKeyboardService = Mockery::mock(TelegramCustomKeyboardService::class);
        $notificationService = Mockery::mock(PaymentReminderNotificationService::class);

        $this->action = new CallBackAction(
            $this->botService,
            $this->userRepository,
            $this->keyboardService,
            $this->logService,
            $authAction,
            $authService,
            $messageBuilder,
            $creditService,
            $logoutService,
            $billingFacade,
            $paymentReminderRepository,
            $customKeyboardService,
            $notificationService
        );

        Log::spy();
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_can_handle_callback_queries()
    {
        // Arrange
        $callbackUpdate = Mockery::mock(CallbackQueryUpdateDTO::class);
        $callbackUpdate->shouldReceive('isCallbackQuery')->andReturn(true);

        // Act
        $result = $this->action->canHandle($callbackUpdate);

        // Assert
        $this->assertTrue($result);
    }

    public function test_it_cannot_handle_non_callback_queries()
    {
        // Arrange
        $messageUpdate = Mockery::mock(MessageUpdateDTO::class);
        $messageUpdate->shouldReceive('isCallbackQuery')->andReturn(false);

        // Act
        $result = $this->action->canHandle($messageUpdate);

        // Assert
        $this->assertFalse($result);
    }

    public function test_it_cannot_handle_message_updates()
    {
        // Arrange
        $messageUpdate = Mockery::mock(MessageUpdateDTO::class);
        $messageUpdate->shouldReceive('isCallbackQuery')->andReturn(false);

        // Act
        $result = $this->action->canHandle($messageUpdate);

        // Assert
        $this->assertFalse($result);
    }

    public function test_it_handles_callback_updates_and_logs_info()
    {
        // Arrange
        $callbackUpdate = Mockery::mock(CallbackQueryUpdateDTO::class);
        $callbackUpdate->shouldReceive('getMessageID')->andReturn(123);
        $callbackUpdate->shouldReceive('getCallbackData')->andReturn('test_callback');

        $user = Mockery::mock(User::class);
        $user->shouldReceive('offsetExists')->andReturn(true);
        $user->shouldReceive('setAttribute')->andReturn(true);
        $user->shouldReceive('getAttribute')->with('id')->andReturn(1);
        $user->shouldReceive('getAttribute')->with('telegram_chat_id')->andReturn('123456789');
        $user->shouldReceive('__isset')->andReturn(true);
        $user->id = 1;
        $user->telegram_chat_id = '123456789';

        // Mock the services that will be called in parseCallbackData
        $this->keyboardService->shouldReceive('getButtonWithDescription')
            ->with('test_callback', \App\Enums\BotType::INFORMER)
            ->andReturn([
                'description' => 'Test description',
                'keyboard' => ['test' => 'keyboard']
            ]);

        $mockBot = Mockery::mock(\Telegram\Bot\Api::class);
        $mockBot->shouldReceive('editMessageText')->once();
        $this->botService->shouldReceive('informerBot')->andReturn($mockBot);

        // Act
        $this->action->handle($callbackUpdate, $user);

        // Assert
        Log::shouldHaveReceived('info')
            ->with('CallBackAction', [
                'updates' => $callbackUpdate,
                'user' => $user,
            ])
            ->once();

        $this->assertTrue(true); // Explicit assertion
    }

    public function test_it_processes_different_update_types_correctly()
    {
        // Arrange
        $callbackUpdate = Mockery::mock(CallbackQueryUpdateDTO::class);
        $messageUpdate = Mockery::mock(MessageUpdateDTO::class);

        $callbackUpdate->shouldReceive('isCallbackQuery')->andReturn(true);
        $messageUpdate->shouldReceive('isCallbackQuery')->andReturn(false);

        // Act & Assert
        $this->assertTrue($this->action->canHandle($callbackUpdate));
        $this->assertFalse($this->action->canHandle($messageUpdate));
    }
}
