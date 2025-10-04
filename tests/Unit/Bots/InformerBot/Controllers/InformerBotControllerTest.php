<?php

namespace Tests\Unit\Bots\InformerBot\Controllers;

use App\Bots\InformerBot\Controllers\InformerBotController;
use App\Bots\InformerBot\InformerBotHandler;
use App\Http\Requests\TelegramInformerRequest;
use Mockery;
use Tests\TestCase;

class InformerBotControllerTest extends TestCase
{
    private InformerBotController $controller;
    private InformerBotHandler $informerHandler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->informerHandler = Mockery::mock(InformerBotHandler::class);
        $this->controller = new InformerBotController($this->informerHandler);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_delegates_to_handler()
    {
        // Arrange
        $request = Mockery::mock(TelegramInformerRequest::class);

        $this->informerHandler->shouldReceive('handle')
            ->with($request)
            ->once();

        // Act
        $this->controller->__invoke($request);

        // Assert
        $this->assertTrue(true); // Explicit assertion
    }

    public function test_it_accepts_telegram_informer_request()
    {
        // Arrange
        $request = Mockery::mock(TelegramInformerRequest::class);

        $this->informerHandler->shouldReceive('handle')
            ->with($request)
            ->once();

        // Act & Assert
        $this->assertNull($this->controller->__invoke($request));
    }

    public function test_controller_is_invokable()
    {
        // Arrange
        $request = Mockery::mock(TelegramInformerRequest::class);
        
        $this->informerHandler->shouldReceive('handle')
            ->with($request)
            ->once();

        // Act & Assert
        $this->assertTrue(is_callable($this->controller));
        ($this->controller)($request); // Fix: wrap in parentheses
    }
}