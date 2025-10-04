<?php

namespace Tests\Unit\Services;

use App\Models\User;
use App\Bots\FeedbackBot\Services\SupportResponseService;
use App\Services\TelegramBotService;
use Mockery;
use Tests\TestCase;
use Telegram\Bot\Api;

class SupportResponseServiceTest extends TestCase
{
    private SupportResponseService $supportResponseService;
    private TelegramBotService $telegramBotService;
    private Api $feedbackBot;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->feedbackBot = Mockery::mock(Api::class);
        $this->telegramBotService = Mockery::mock(TelegramBotService::class);
        $this->telegramBotService
            ->shouldReceive('feedbackBot')
            ->andReturn($this->feedbackBot);

        $this->supportResponseService = new SupportResponseService($this->telegramBotService);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_can_send_text_response()
    {
        // Arrange
        $customer = User::factory()->make(['telegram_chat_id' => '12345']);

        $this->feedbackBot
            ->shouldReceive('sendMessage')
            ->once()
            ->with([
                'chat_id' => '12345',
                'text' => 'Hello customer',
            ]);

        // Act
        $this->supportResponseService->sendTextResponse($customer, 'Hello customer');

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }

    public function test_it_can_send_photo_response()
    {
        // Arrange
        $customer = User::factory()->make(['telegram_chat_id' => '12345']);

        $this->feedbackBot
            ->shouldReceive('sendPhoto')
            ->once()
            ->with([
                'chat_id' => '12345',
                'photo' => 'photo_file_id',
                'caption' => 'Photo caption',
            ]);

        // Act
        $this->supportResponseService->sendPhotoResponse($customer, 'photo_file_id', 'Photo caption');

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }

    public function test_it_can_send_photo_response_without_caption()
    {
        // Arrange
        $customer = User::factory()->make(['telegram_chat_id' => '12345']);

        $this->feedbackBot
            ->shouldReceive('sendPhoto')
            ->once()
            ->with([
                'chat_id' => '12345',
                'photo' => 'photo_file_id',
                'caption' => '',
            ]);

        // Act
        $this->supportResponseService->sendPhotoResponse($customer, 'photo_file_id');

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }

    public function test_it_can_send_video_response()
    {
        // Arrange
        $customer = User::factory()->make(['telegram_chat_id' => '12345']);

        $this->feedbackBot
            ->shouldReceive('sendVideo')
            ->once()
            ->with([
                'chat_id' => '12345',
                'video' => 'video_file_id',
                'caption' => 'Video caption',
            ]);

        // Act
        $this->supportResponseService->sendVideoResponse($customer, 'video_file_id', 'Video caption');

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }

    public function test_it_can_send_voice_response()
    {
        // Arrange
        $customer = User::factory()->make(['telegram_chat_id' => '12345']);

        $this->feedbackBot
            ->shouldReceive('sendVoice')
            ->once()
            ->with([
                'chat_id' => '12345',
                'voice' => 'voice_file_id',
            ]);

        // Act
        $this->supportResponseService->sendVoiceResponse($customer, 'voice_file_id');

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }

    public function test_it_can_send_document_response()
    {
        // Arrange
        $customer = User::factory()->make(['telegram_chat_id' => '12345']);

        $this->feedbackBot
            ->shouldReceive('sendDocument')
            ->once()
            ->with([
                'chat_id' => '12345',
                'document' => 'document_file_id',
                'caption' => 'Document caption',
            ]);

        // Act
        $this->supportResponseService->sendDocumentResponse($customer, 'document_file_id', 'Document caption');

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }

    public function test_it_can_send_sticker_response()
    {
        // Arrange
        $customer = User::factory()->make(['telegram_chat_id' => '12345']);

        $this->feedbackBot
            ->shouldReceive('sendSticker')
            ->once()
            ->with([
                'chat_id' => '12345',
                'sticker' => 'sticker_file_id',
            ]);

        // Act
        $this->supportResponseService->sendStickerResponse($customer, 'sticker_file_id');

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }

    public function test_it_does_not_send_message_for_null_text()
    {
        // Arrange
        $customer = User::factory()->make(['telegram_chat_id' => '12345']);

        $this->feedbackBot
            ->shouldNotReceive('sendMessage');

        // Act
        $this->supportResponseService->sendTextResponse($customer, null);

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }

    public function test_it_does_not_send_message_for_empty_text()
    {
        // Arrange
        $customer = User::factory()->make(['telegram_chat_id' => '12345']);

        $this->feedbackBot
            ->shouldNotReceive('sendMessage');

        // Act
        $this->supportResponseService->sendTextResponse($customer, '');

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }
}