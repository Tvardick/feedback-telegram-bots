<?php

namespace Tests\Feature;

use App\Jobs\SendPaymentReminderJob;
use App\Models\PaymentReminder;
use App\Models\User;
use App\Services\PaymentReminderNotificationService;
use App\Services\TelegramBotService;
use App\Services\TelegramKeyboardService;
use App\Enums\BotType;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class PaymentReminderNotificationTest extends TestCase
{
    use RefreshDatabase;

    private PaymentReminderNotificationService $notificationService;
    private TelegramBotService $botService;
    private TelegramKeyboardService $keyboardService;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->botService = Mockery::mock(TelegramBotService::class);
        $this->keyboardService = Mockery::mock(TelegramKeyboardService::class);
        
        $this->notificationService = new PaymentReminderNotificationService(
            $this->botService,
            $this->keyboardService
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_sends_three_day_reminder_with_correct_message_format()
    {
        // Arrange
        $user = User::factory()->create(['telegram_chat_id' => '123456789']);
        $reminder = PaymentReminder::factory()->create([
            'user_id' => $user->id,
            'internet_tariff_name' => 'УЛЬТРА',
            'internet_tariff_cost' => 270.00,
            'additional_tariff_name' => null,
            'additional_tariff_cost' => null,
            'total_monthly_cost' => 270.00,
        ]);

        $balanceData = ['balance' => 150.50];
        
        $mockKeyboard = [
            'keyboard' => [
                'inline_keyboard' => [
                    [['text' => 'EasyPay', 'url' => 'https://easypay.ua/...']]
                ]
            ]
        ];

        $this->mockKeyboardService($mockKeyboard);
        $this->mockBotService($user, function ($params) {
            return str_contains($params['text'], '3 дні') 
                && str_contains($params['text'], '150.50 грн')
                && str_contains($params['text'], '270.00 грн')
                && str_contains($params['text'], '119.50 грн') // needed amount
                && str_contains($params['text'], 'УЛЬТРА');
        });

        // Act
        $this->notificationService->sendReminder($reminder, $balanceData, '3_days');

        // Assert - Verified by mock expectations + check reminder was updated
        $reminder->refresh();
        $this->assertEquals(Carbon::today()->toDateString(), $reminder->last_reminder_sent);
        $this->assertEquals('3_days', $reminder->last_reminder_type);
        $this->assertEquals(150.50, $reminder->last_balance_check);
    }

    public function test_sends_one_day_reminder_with_correct_message_format()
    {
        // Arrange
        $user = User::factory()->create(['telegram_chat_id' => '987654321']);
        $reminder = PaymentReminder::factory()->create([
            'user_id' => $user->id,
            'internet_tariff_name' => 'МАКСИМУМ',
            'internet_tariff_cost' => 340.00,
            'additional_tariff_name' => 'Цифрове ТВ Преміум',
            'additional_tariff_cost' => 60.00,
            'total_monthly_cost' => 400.00,
        ]);

        $balanceData = ['balance' => 200.00];
        
        $mockKeyboard = ['keyboard' => ['inline_keyboard' => []]];
        
        $this->mockKeyboardService($mockKeyboard);
        $this->mockBotService($user, function ($params) {
            return str_contains($params['text'], '1 день') 
                && str_contains($params['text'], '200.00 грн')
                && str_contains($params['text'], '400.00 грн')
                && str_contains($params['text'], '200.00 грн') // needed amount
                && str_contains($params['text'], 'МАКСИМУМ')
                && str_contains($params['text'], 'Цифрове ТВ Преміум');
        });

        // Act
        $this->notificationService->sendReminder($reminder, $balanceData, '1_day');

        // Assert
        $reminder->refresh();
        $this->assertEquals('1_day', $reminder->last_reminder_type);
    }

    public function test_includes_payment_buttons_in_notification()
    {
        // Arrange
        $user = User::factory()->create(['telegram_chat_id' => '123456789']);
        $reminder = PaymentReminder::factory()->create(['user_id' => $user->id]);
        $balanceData = ['balance' => 100.00];
        
        $mockKeyboard = [
            'keyboard' => [
                'inline_keyboard' => [
                    [
                        ['text' => 'EasyPay', 'url' => 'https://easypay.ua/...'],
                        ['text' => 'City24', 'url' => 'https://city24.ua/...']
                    ],
                    [
                        ['text' => 'Portmone', 'url' => 'https://portmone.com.ua/...']
                    ]
                ]
            ]
        ];

        $this->mockKeyboardService($mockKeyboard);
        
        $informerBot = Mockery::mock();
        $this->botService->shouldReceive('informerBot')->andReturn($informerBot);
        
        $informerBot->shouldReceive('sendMessage')
            ->once()
            ->with(Mockery::on(function ($params) use ($user) {
                $keyboard = json_decode($params['reply_markup'], true);
                
                return $params['chat_id'] === $user->telegram_chat_id
                    && isset($keyboard['inline_keyboard'])
                    && count($keyboard['inline_keyboard']) >= 2 // Payment buttons + toggle button
                    && $this->arrayContainsText($keyboard['inline_keyboard'], 'EasyPay')
                    && $this->arrayContainsText($keyboard['inline_keyboard'], 'toggleReminders');
            }));

        // Act
        $this->notificationService->sendReminder($reminder, $balanceData, '3_days');

        // Assert - Verified by mock expectations
        $this->assertTrue(true);
    }

    public function test_handles_keyboard_service_failure_gracefully()
    {
        // Arrange
        $user = User::factory()->create(['telegram_chat_id' => '123456789']);
        $reminder = PaymentReminder::factory()->create(['user_id' => $user->id]);
        $balanceData = ['balance' => 100.00];

        $this->keyboardService->shouldReceive('getButtonWithDescription')
            ->with('howItCosts', BotType::INFORMER)
            ->andThrow(new \Exception('Keyboard service error'));

        $informerBot = Mockery::mock();
        $this->botService->shouldReceive('informerBot')->andReturn($informerBot);
        
        // Should still send message with minimal keyboard
        $informerBot->shouldReceive('sendMessage')
            ->once()
            ->with(Mockery::on(function ($params) use ($user) {
                $keyboard = json_decode($params['reply_markup'], true);
                return $params['chat_id'] === $user->telegram_chat_id
                    && isset($keyboard['inline_keyboard']);
            }));

        // Act & Assert - Should not throw exception
        $this->notificationService->sendReminder($reminder, $balanceData, '3_days');
        $this->assertTrue(true);
    }

    public function test_send_payment_reminder_job_processes_correctly()
    {
        // Arrange
        $user = User::factory()->create(['telegram_chat_id' => '123456789']);
        $reminder = PaymentReminder::factory()->create(['user_id' => $user->id]);
        
        $job = new SendPaymentReminderJob($reminder, ['balance' => 100.00], '3_days');
        
        $mockKeyboard = ['keyboard' => ['inline_keyboard' => []]];
        $this->mockKeyboardService($mockKeyboard);
        $this->mockBotService($user, function () { return true; });

        // Act
        $job->handle($this->notificationService);

        // Assert - Verified by mock expectations
        $this->assertTrue(true);
    }

    private function mockKeyboardService(array $mockKeyboard): void
    {
        $this->keyboardService->shouldReceive('getButtonWithDescription')
            ->with('howItCosts', BotType::INFORMER)
            ->andReturn($mockKeyboard);
    }

    private function mockBotService(User $user, callable $messageValidator): void
    {
        $informerBot = Mockery::mock();
        $this->botService->shouldReceive('informerBot')->andReturn($informerBot);
        
        $informerBot->shouldReceive('sendMessage')
            ->once()
            ->with(Mockery::on(function ($params) use ($user, $messageValidator) {
                return $params['chat_id'] === $user->telegram_chat_id
                    && $params['parse_mode'] === 'Markdown'
                    && isset($params['reply_markup'])
                    && $messageValidator($params);
            }));
    }

    private function arrayContainsText(array $keyboard, string $searchText): bool
    {
        foreach ($keyboard as $row) {
            foreach ($row as $button) {
                if (isset($button['text']) && str_contains($button['text'], $searchText)) {
                    return true;
                }
                if (isset($button['callback_data']) && str_contains($button['callback_data'], $searchText)) {
                    return true;
                }
            }
        }
        return false;
    }
}