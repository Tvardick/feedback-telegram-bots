<?php

namespace App\Services;

use App\Exceptions\UserLevelException;
use App\Helpers\Telegram\Keyboard;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Log;

class StaffManagementService
{
    public function __construct(
        private readonly TelegramBotService $botService,
        private readonly UserRepositoryInterface $userRepository,
    ) {}

    /**
     * Display staff access management interface to admin user.
     *
     * Shows two lists:
     * 1. Active support staff with block buttons
     * 2. Blocked support staff with unblock buttons
     *
     * @param  User  $admin  The admin user requesting the interface
     * @return array{sent_messages: int, active_staff: int, blocked_staff: int}
     */
    public function displayStaffAccessInterface(User $admin): array
    {
        $this->validateAdminPermissions($admin);

        $activeStaff = $this->getActiveStaff();
        $blockedStaff = $this->getBlockedStaff();

        $results = [
            'sent_messages' => 0,
            'active_staff' => $activeStaff->count(),
            'blocked_staff' => $blockedStaff->count(),
        ];

        // Send active staff list with block buttons
        if ($activeStaff->isNotEmpty()) {
            $this->sendActiveStaffList($admin, $activeStaff);
            $results['sent_messages']++;
        }

        // Send blocked staff list with unblock buttons
        if ($blockedStaff->isNotEmpty()) {
            $this->sendBlockedStaffList($admin, $blockedStaff);
            $results['sent_messages']++;
        }

        // Log the operation
        Log::info('Staff management interface displayed', [
            'admin_id' => $admin->id,
            'active_staff_count' => $results['active_staff'],
            'blocked_staff_count' => $results['blocked_staff'],
        ]);

        return $results;
    }

    /**
     * Get all active support staff (with access).
     */
    public function getActiveStaff(): Collection
    {
        return $this->userRepository->getSupportsWithAccess();
    }

    /**
     * Get all blocked support staff (without access).
     */
    public function getBlockedStaff(): Collection
    {
        return $this->userRepository->getSupportsWithoutAccess();
    }

    /**
     * Create keyboard buttons for staff members.
     *
     * @param  string  $actionType  'block' or 'unblock'
     * @return array Array of button data
     */
    public function createStaffButtons(Collection|SupportCollection $staffMembers, string $actionType): array
    {
        $emoji = $actionType === 'block' ? '❌' : '✅';

        return $staffMembers->map(fn ($staff) => [
            'text' => $staff->username.$emoji,
            'callback_data' => $actionType.' '.$staff->telegram_chat_id,
        ])->all();
    }

    /**
     * Send active staff list with block buttons.
     */
    private function sendActiveStaffList(User $admin, Collection $activeStaff): void
    {
        $buttons = $this->createStaffButtons($activeStaff, 'block');
        $keyboard = Keyboard::make()->inline()->rowBuilder($buttons, 1);

        $this->botService->feedbackBot()->sendMessage([
            'chat_id' => $admin->telegram_chat_id,
            'text' => 'Усі співробітники хто може спілкуватися з абонами',
            'reply_markup' => $keyboard,
        ]);
    }

    /**
     * Send blocked staff list with unblock buttons.
     */
    private function sendBlockedStaffList(User $admin, Collection $blockedStaff): void
    {
        $buttons = $this->createStaffButtons($blockedStaff, 'unblock');
        $keyboard = Keyboard::make()->inline()->rowBuilder($buttons, 1);

        $this->botService->feedbackBot()->sendMessage([
            'chat_id' => $admin->telegram_chat_id,
            'text' => 'Усі хто заблоковані',
            'reply_markup' => $keyboard,
        ]);
    }

    /**
     * Validate that the user has admin permissions.
     *
     * @throws \Exception
     */
    private function validateAdminPermissions(User $user): void
    {
        if (! $user->role->isAdmin()) {
            throw new UserLevelException(__('messages.access_denied'));
        }
    }

    /**
     * Get staff statistics.
     *
     * @return array{total: int, active: int, blocked: int}
     */
    public function getStaffStatistics(): array
    {
        $activeCount = $this->getActiveStaff()->count();
        $blockedCount = $this->getBlockedStaff()->count();

        return [
            'total' => $activeCount + $blockedCount,
            'active' => $activeCount,
            'blocked' => $blockedCount,
        ];
    }

    /**
     * Block support staff member access.
     *
     * @param  string  $telegramChatId  Telegram chat ID of staff to block
     * @param  User  $admin  Admin performing the action
     * @param  int  $messageId  Message ID to delete after blocking
     * @return array{success: bool, message: string, user: ?User}
     */
    public function blockStaffMember(string $telegram_id, User $admin, int $messageId): array
    {
        $this->validateAdminPermissions($admin);

        $staffUser = $this->userRepository->findByTelegramId((int) $telegram_id);

        if (! $staffUser) {
            return [
                'success' => false,
                'message' => 'Користувача не знайдено',
                'user' => null,
            ];
        }

        if (! $staffUser->role->isSupport()) {
            return [
                'success' => false,
                'message' => 'Користувач не є співробітником підтримки',
                'user' => $staffUser,
            ];
        }

        // Update access status
        $staffUser->update(['has_access' => false]);

        // Delete the original message with buttons
        $this->botService->feedbackBot()->deleteMessage([
            'chat_id' => $admin->telegram_chat_id,
            'message_id' => $messageId,
        ]);

        // Send confirmation message
        $this->botService->feedbackBot()->sendMessage([
            'chat_id' => $admin->telegram_chat_id,
            'text' => "Cпівробітник: {$staffUser->username} був заблокований",
        ]);

        Log::info('Staff member blocked', [
            'admin_id' => $admin->id,
            'blocked_user_id' => $staffUser->id,
            'blocked_username' => $staffUser->username,
        ]);

        return [
            'success' => true,
            'message' => "Cпівробітник: {$staffUser->username} був заблокований",
            'user' => $staffUser,
        ];
    }

    /**
     * Unblock support staff member access.
     *
     * @param  string  $telegramChatId  Telegram chat ID of staff to unblock
     * @param  User  $admin  Admin performing the action
     * @param  int  $messageId  Message ID to delete after unblocking
     * @return array{success: bool, message: string, user: ?User}
     */
    public function unblockStaffMember(string $telegramChatId, User $admin, int $messageId): array
    {
        $this->validateAdminPermissions($admin);

        $staffUser = $this->userRepository->findByTelegramId((int) $telegramChatId);

        if (! $staffUser) {
            return [
                'success' => false,
                'message' => 'Користувача не знайдено',
                'user' => null,
            ];
        }

        if (! $staffUser->role->isSupport()) {
            return [
                'success' => false,
                'message' => 'Користувач не є співробітником підтримки',
                'user' => $staffUser,
            ];
        }

        // Update access status
        $staffUser->update(['has_access' => true]);

        // Delete the original message with buttons
        $this->botService->feedbackBot()->deleteMessage([
            'chat_id' => $admin->telegram_chat_id,
            'message_id' => $messageId,
        ]);

        // Send confirmation message
        $this->botService->feedbackBot()->sendMessage([
            'chat_id' => $admin->telegram_chat_id,
            'text' => "Cпівробітник: {$staffUser->username} був розблокований",
        ]);

        Log::info('Staff member unblocked', [
            'admin_id' => $admin->id,
            'unblocked_user_id' => $staffUser->id,
            'unblocked_username' => $staffUser->username,
        ]);

        return [
            'success' => true,
            'message' => "Cпівробітник: {$staffUser->username} був розблокований",
            'user' => $staffUser,
        ];
    }
}
