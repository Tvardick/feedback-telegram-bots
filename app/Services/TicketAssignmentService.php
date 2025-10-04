<?php

namespace App\Services;

use App\Helpers\Telegram\Keyboard;
use App\Models\Group;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class TicketAssignmentService
{
    public function __construct(
        private readonly TelegramBotService $botService,
    ) {}

    /**
     * Assign ticket to support staff member.
     *
     * Updates the original notification message to show assigned staff and group link.
     *
     * @param int $groupId Group ID from callback data
     * @param User $staff Staff member taking the ticket
     * @param int $messageId Original notification message ID
     * @return array{success: bool, message: string, group: ?Group}
     */
    public function assignTicketToStaff(int $groupId, User $staff, int $messageId): array
    {
        $this->validateStaffPermissions($staff);

        $group = Group::find($groupId);
        
        if (!$group) {
            return [
                'success' => false,
                'message' => 'Група не знайдена',
                'group' => null,
            ];
        }

        if (empty($group->invite_link)) {
            return [
                'success' => false,
                'message' => 'Посилання на групу недоступне',
                'group' => $group,
            ];
        }

        // Create button with group link
        $buttons = [
            ['text' => 'Посилання на чат', 'url' => $group->invite_link],
        ];
        $keyboard = Keyboard::make()->inline()->rowBuilder($buttons, 1);

        // Update the original notification message
        $this->botService->feedbackBot()->editMessageText([
            'chat_id' => config('telegram.channels.feedback_bot.feedback_group'),
            'message_id' => $messageId,
            'text' => "Заявку оброблює {$staff->username}",
            'reply_markup' => $keyboard,
        ]);

        Log::info('Ticket assigned to staff member', [
            'staff_id' => $staff->id,
            'staff_username' => $staff->username,
            'group_id' => $group->id,
            'group_name' => $group->name,
            'message_id' => $messageId,
        ]);

        return [
            'success' => true,
            'message' => "Заявку призначено співробітнику {$staff->username}",
            'group' => $group,
        ];
    }

    /**
     * Parse group ID from callback data.
     *
     * @param string $callbackData Callback data like "get_ticket 1"
     * @return int|null Group ID or null if invalid
     */
    public function parseGroupIdFromCallback(string $callbackData): ?int
    {
        if (!str_contains($callbackData, 'get_ticket')) {
            return null;
        }

        $groupIdStr = mb_substr($callbackData, 11, 1);
        return is_numeric($groupIdStr) ? (int) $groupIdStr : null;
    }

    /**
     * Check if callback data is ticket assignment request.
     *
     * @param string $callbackData
     * @return bool
     */
    public function isTicketAssignmentCallback(string $callbackData): bool
    {
        return str_contains($callbackData, 'get_ticket');
    }

    /**
     * Validate that the user has staff permissions to take tickets.
     *
     * @throws \Exception
     */
    private function validateStaffPermissions(User $user): void
    {
        if (!$user->role->isSupport() && !$user->role->isAdmin()) {
            throw new \Exception(__('messages.access_denied'));
        }

        if ($user->role->isSupport() && !$user->has_access) {
            throw new \Exception('Ваш доступ заблокований');
        }
    }

    /**
     * Get ticket assignment statistics.
     *
     * @return array{available_groups: int, active_assignments: int}
     */
    public function getAssignmentStatistics(): array
    {
        $availableGroups = Group::where('invite_link', '!=', '')->count();
        
        // This would require tracking active assignments in database
        // For now returning basic stats
        return [
            'available_groups' => $availableGroups,
            'active_assignments' => 0, // TODO: implement if needed
        ];
    }
}