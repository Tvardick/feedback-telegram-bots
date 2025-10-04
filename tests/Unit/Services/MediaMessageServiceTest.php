<?php

namespace Tests\Unit\Services;

use App\DTO\Telegram\MessageUpdateDTO;
use App\Models\User;
use App\Bots\FeedbackBot\Services\MediaMessageService;
use App\Bots\FeedbackBot\Services\SupportResponseService;
use Mockery;
use Tests\TestCase;

class MediaMessageServiceTest extends TestCase
{
    private MediaMessageService $mediaMessageService;
    private SupportResponseService $supportResponseService;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->supportResponseService = Mockery::mock(SupportResponseService::class);
        $this->mediaMessageService = new MediaMessageService($this->supportResponseService);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_can_process_text_message()
    {
        // Arrange
        $customer = User::factory()->make();
        $updates = Mockery::mock(MessageUpdateDTO::class);
        $updates->shouldReceive('toArray')->andReturn([
            'text' => 'Hello from support'
        ]);

        $this->supportResponseService
            ->shouldReceive('sendTextResponse')
            ->once()
            ->with($customer, 'Hello from support');

        // Act
        $this->mediaMessageService->processMessageAndRespond($updates, $customer);

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }

    public function test_it_can_process_photo_message()
    {
        // Arrange
        $customer = User::factory()->make();
        $updates = Mockery::mock(MessageUpdateDTO::class);
        $updates->shouldReceive('toArray')->andReturn([
            'photo' => [['file_id' => 'photo_123']],
            'caption' => 'Photo caption'
        ]);

        $this->supportResponseService
            ->shouldReceive('sendPhotoResponse')
            ->once()
            ->with($customer, 'photo_123', 'Photo caption');

        // Act
        $this->mediaMessageService->processMessageAndRespond($updates, $customer);

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }

    public function test_it_can_process_photo_message_without_caption()
    {
        // Arrange
        $customer = User::factory()->make();
        $updates = Mockery::mock(MessageUpdateDTO::class);
        $updates->shouldReceive('toArray')->andReturn([
            'photo' => [['file_id' => 'photo_123']]
        ]);

        $this->supportResponseService
            ->shouldReceive('sendPhotoResponse')
            ->once()
            ->with($customer, 'photo_123', null);

        // Act
        $this->mediaMessageService->processMessageAndRespond($updates, $customer);

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }

    public function test_it_can_process_video_message()
    {
        // Arrange
        $customer = User::factory()->make();
        $updates = Mockery::mock(MessageUpdateDTO::class);
        $updates->shouldReceive('toArray')->andReturn([
            'video' => ['file_id' => 'video_123'],
            'caption' => 'Video caption'
        ]);

        $this->supportResponseService
            ->shouldReceive('sendVideoResponse')
            ->once()
            ->with($customer, 'video_123', 'Video caption');

        // Act
        $this->mediaMessageService->processMessageAndRespond($updates, $customer);

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }

    public function test_it_can_process_video_note_message()
    {
        // Arrange
        $customer = User::factory()->make();
        $updates = Mockery::mock(MessageUpdateDTO::class);
        $updates->shouldReceive('toArray')->andReturn([
            'video_note' => ['file_id' => 'video_note_123']
        ]);

        $this->supportResponseService
            ->shouldReceive('sendVideoResponse')
            ->once()
            ->with($customer, 'video_note_123', null);

        // Act
        $this->mediaMessageService->processMessageAndRespond($updates, $customer);

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }

    public function test_it_can_process_voice_message()
    {
        // Arrange
        $customer = User::factory()->make();
        $updates = Mockery::mock(MessageUpdateDTO::class);
        $updates->shouldReceive('toArray')->andReturn([
            'voice' => ['file_id' => 'voice_123']
        ]);

        $this->supportResponseService
            ->shouldReceive('sendVoiceResponse')
            ->once()
            ->with($customer, 'voice_123');

        // Act
        $this->mediaMessageService->processMessageAndRespond($updates, $customer);

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }

    public function test_it_can_process_document_message()
    {
        // Arrange
        $customer = User::factory()->make();
        $updates = Mockery::mock(MessageUpdateDTO::class);
        $updates->shouldReceive('toArray')->andReturn([
            'document' => ['file_id' => 'document_123'],
            'caption' => 'Document caption'
        ]);

        $this->supportResponseService
            ->shouldReceive('sendDocumentResponse')
            ->once()
            ->with($customer, 'document_123', 'Document caption');

        // Act
        $this->mediaMessageService->processMessageAndRespond($updates, $customer);

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }

    public function test_it_can_process_sticker_message()
    {
        // Arrange
        $customer = User::factory()->make();
        $updates = Mockery::mock(MessageUpdateDTO::class);
        $updates->shouldReceive('toArray')->andReturn([
            'sticker' => ['file_id' => 'sticker_123'],
            'text' => null // Stickers have null text
        ]);

        $this->supportResponseService
            ->shouldReceive('sendStickerResponse')
            ->once()
            ->with($customer, 'sticker_123');

        // Should NOT call sendTextResponse for stickers
        $this->supportResponseService
            ->shouldNotReceive('sendTextResponse');

        // Act
        $this->mediaMessageService->processMessageAndRespond($updates, $customer);

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }

    public function test_it_ignores_null_sticker_data()
    {
        // Arrange
        $customer = User::factory()->make();
        $updates = Mockery::mock(MessageUpdateDTO::class);
        $updates->shouldReceive('toArray')->andReturn([
            'sticker' => null, // Null sticker data from DTO
            'text' => null
        ]);

        // Should NOT call any response methods
        $this->supportResponseService
            ->shouldNotReceive('sendStickerResponse')
            ->shouldNotReceive('sendTextResponse');

        // Act
        $this->mediaMessageService->processMessageAndRespond($updates, $customer);

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }

    public function test_it_ignores_empty_media_data()
    {
        // Arrange
        $customer = User::factory()->make();
        $updates = Mockery::mock(MessageUpdateDTO::class);
        $updates->shouldReceive('toArray')->andReturn([
            'photo' => null,
            'video' => null,
            'sticker' => null,
            'voice' => null,
            'document' => null,
            'text' => 'This is text message' // Should fall back to text
        ]);

        $this->supportResponseService
            ->shouldReceive('sendTextResponse')
            ->once()
            ->with($customer, 'This is text message');

        // Should NOT call any media response methods
        $this->supportResponseService
            ->shouldNotReceive('sendStickerResponse')
            ->shouldNotReceive('sendPhotoResponse')
            ->shouldNotReceive('sendVideoResponse')
            ->shouldNotReceive('sendVoiceResponse')
            ->shouldNotReceive('sendDocumentResponse');

        // Act
        $this->mediaMessageService->processMessageAndRespond($updates, $customer);

        // Assert - expectations verified by Mockery
        $this->assertTrue(true);
    }
}