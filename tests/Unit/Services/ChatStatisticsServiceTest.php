<?php

namespace Tests\Unit\Services;

use App\Enums\ChatHistoryState;
use App\Models\ChatHistory;
use App\Bots\FeedbackBot\Services\ChatStatisticsService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatStatisticsServiceTest extends TestCase
{
    use RefreshDatabase;

    private ChatStatisticsService $chatStatisticsService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->chatStatisticsService = new ChatStatisticsService();
    }

    public function test_it_can_get_total_chats_count()
    {
        // Arrange
        ChatHistory::factory()->count(5)->create();

        // Act
        $result = $this->chatStatisticsService->getTotalChatsCount();

        // Assert
        $this->assertEquals(5, $result);
    }

    public function test_it_can_get_active_chats_count()
    {
        // Arrange
        ChatHistory::factory()->active()->count(3)->create();
        ChatHistory::factory()->closed()->count(2)->create();

        // Act
        $result = $this->chatStatisticsService->getActiveChatsCount();

        // Assert
        $this->assertEquals(3, $result);
    }

    public function test_it_can_get_closed_chats_count()
    {
        // Arrange
        ChatHistory::factory()->active()->count(3)->create();
        ChatHistory::factory()->closed()->count(2)->create();

        // Act
        $result = $this->chatStatisticsService->getClosedChatsCount();

        // Assert
        $this->assertEquals(2, $result);
    }

    public function test_it_can_get_chats_by_date_range()
    {
        // Arrange
        $startDate = Carbon::now()->subDays(7);
        $endDate = Carbon::now()->subDays(1);
        $middleDate = Carbon::now()->subDays(3);

        ChatHistory::factory()->create(['created_at' => $startDate->addHour()]);
        ChatHistory::factory()->create(['created_at' => $middleDate]);
        ChatHistory::factory()->create(['created_at' => $endDate->subHour()]);
        ChatHistory::factory()->create(['created_at' => Carbon::now()]); // Outside range

        // Act
        $result = $this->chatStatisticsService->getChatsByDateRange(
            $startDate,
            $endDate
        );

        // Assert
        $this->assertCount(3, $result);
    }

    public function test_it_can_get_pretty_total_chats()
    {
        // Arrange
        $today = Carbon::today();
        $yesterday = Carbon::yesterday();

        ChatHistory::factory()->count(3)->create(['created_at' => $today]);
        ChatHistory::factory()->count(2)->create(['created_at' => $yesterday]);

        // Act
        $result = $this->chatStatisticsService->getPrettyTotalChats();

        // Assert
        $this->assertIsString($result);
        $this->assertStringContainsString('Date:', $result);
        $this->assertStringContainsString('Total:', $result);
        $this->assertStringContainsString('3', $result);
        $this->assertStringContainsString('2', $result);
    }

    public function test_it_returns_empty_string_when_no_chats_exist()
    {
        // Act
        $result = $this->chatStatisticsService->getPrettyTotalChats();

        // Assert
        $this->assertEquals('', $result);
    }
}