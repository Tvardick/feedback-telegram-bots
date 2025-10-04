<?php

namespace App\Bots\FeedbackBot\Actions;

use App\Contracts\TelegramActionInterface;
use App\DTO\Telegram\TelegramUpdateDTO;
use App\Models\User;
use App\Services\CallbackNotificationService;
use App\Services\ChatSessionCallbackService;
use App\Services\CreditService;
use App\Services\StaffManagementService;
use App\Services\TicketAssignmentService;
use App\Services\UserRoleService;

class CallBackAction implements TelegramActionInterface
{
    private User $user;

    private int $message_id;

    private string $callback_data;

    public function __construct(
        private readonly StaffManagementService $staffManagementService,
        private readonly TicketAssignmentService $ticketAssignmentService,
        private readonly ChatSessionCallbackService $chatSessionService,
        private readonly UserRoleService $userRoleService,
        private readonly CallbackNotificationService $notificationService,
        private readonly CreditService $creditService
    ) {}

    public function handle(TelegramUpdateDTO $updates, User $user): void
    {
        $this->user = $user;
        $this->callback_data = $updates->getCallbackData();
        $this->message_id = $updates->getMessageID();

        if ($this->ticketAssignmentService->isTicketAssignmentCallback($this->callback_data)) {
            $this->handleTicketAssignment();

            return;
        }

        $map = $this->getCallbackActionMap();

        if (array_key_exists($this->callback_data, $map)) {
            $map[$this->callback_data]();
        }
    }

    public function canHandle(TelegramUpdateDTO $updates): bool
    {
        return $updates->isCallBackQuery();
    }

    /**
     * @return array of methods that will be called
     */
    private function getCallbackActionMap(): array
    {
        return [
            'help_me' => fn () => $this->makeStartChat(),
            'thanks_for_help' => fn () => $this->makeStopChat(),
            'role_customer' => fn () => $this->makeRoleCustomer(),
            'role_support' => fn () => $this->makeRoleSupport(),
            'activate_credit' => fn () => $this->handleActivateCredit(),
        ];
    }

    private function makeStartChat(): void
    {
        $result = $this->chatSessionService->startChatSession($this->user);

        if ($result['success']) {
            $this->notificationService->sendSuccessNotification(
                $this->user,
                $result['message']
            );
        }
        if (! $result['success']) {
            $this->notificationService->sendErrorNotification(
                $this->user,
                'початку чату',
                $result['message']
            );
        }
    }

    private function makeStopChat(): void
    {
        $result = $this->chatSessionService->stopChatSession($this->user);

        if ($result['success']) {
            $this->notificationService->sendSuccessNotification(
                $this->user,
                $result['message']
            );
        }

        if (! $result['success']) {
            $this->notificationService->sendErrorNotification(
                $this->user,
                'закінчення чату',
                $result['message']
            );
        }
    }

    private function makeRoleCustomer(): void
    {
        $result = $this->userRoleService->changeToCustomer($this->user);

        if ($result['success']) {
            $this->notificationService->sendSuccessNotification(
                $this->user,
                $result['message']
            );
        } else {
            $this->notificationService->sendErrorNotification(
                $this->user,
                'зміні ролі на клієнта',
                $result['message']
            );
        }
    }

    private function makeRoleSupport(): void
    {
        $result = $this->userRoleService->changeToSupport($this->user);

        if ($result['success']) {
            $this->notificationService->sendSuccessNotification(
                $this->user,
                $result['message']
            );
        } else {
            $this->notificationService->sendErrorNotification(
                $this->user,
                'зміні ролі на підтримку',
                $result['message']
            );
        }
    }

    private function handleTicketAssignment(): void
    {
        try {
            $groupId = $this->ticketAssignmentService->parseGroupIdFromCallback($this->callback_data);

            if (! $groupId) {
                $this->notificationService->sendInvalidCallbackNotification($this->user, $this->callback_data);

                return;
            }

            $result = $this->ticketAssignmentService->assignTicketToStaff(
                $groupId,
                $this->user,
                $this->message_id
            );

            if ($result['success']) {
                $this->notificationService->sendSuccessNotification(
                    $this->user,
                    $result['message']
                );
            } else {
                $this->notificationService->sendErrorNotification(
                    $this->user,
                    'призначенні заявки',
                    $result['message']
                );
            }
        } catch (\Exception $e) {
            $this->notificationService->sendErrorNotification(
                $this->user,
                'призначенні заявки',
                $e->getMessage()
            );
        }
    }

    private function handleBlockStaff(string $telegramChatId): void
    {
        try {
            $result = $this->staffManagementService->blockStaffMember(
                $telegramChatId,
                $this->user,
                $this->message_id
            );

            if (! $result['success']) {
                $this->notificationService->sendErrorNotification(
                    $this->user,
                    'блокуванні співробітника',
                    $result['message']
                );
            }
        } catch (\Exception $e) {
            $this->notificationService->sendErrorNotification(
                $this->user,
                'блокуванні співробітника',
                $e->getMessage()
            );
        }
    }

    private function handleUnblockStaff(string $telegramChatId): void
    {
        try {
            $result = $this->staffManagementService->unblockStaffMember(
                $telegramChatId,
                $this->user,
                $this->message_id
            );

            if (! $result['success']) {
                $this->notificationService->sendErrorNotification(
                    $this->user,
                    'розблокуванні співробітника',
                    $result['message']
                );
            }
        } catch (\Exception $e) {
            $this->notificationService->sendErrorNotification(
                $this->user,
                'розблокуванні співробітника',
                $e->getMessage()
            );
        }
    }

    /**
     * Handle credit activation callback
     */
    private function handleActivateCredit(): void
    {
        if (! $this->user->hasAccount()) {
            $this->notificationService->sendErrorNotification(
                $this->user,
                'активації кредиту',
                'Потрібна аутентифікація в системі'
            );

            return;
        }

        try {
            $result = $this->creditService->activateCredit($this->user);

            if ($result['success']) {
                $message = "✅ *Кредит успішно активовано!*\n\n".
                          "📅 Надано днів кредиту: *{$result['days_granted']}*\n\n".
                          "ℹ️ Тепер ви можете користуватися послугами навіть при нульовому балансі.\n\n".
                          '⏰ *Важливо:* Не забудьте поповнити рахунок до закінчення кредитного періоду.';

                $this->notificationService->sendSuccessNotification($this->user, $message);
            } else {
                $errorMessage = $result['error'] ?? 'Невідома помилка при активації кредиту';
                $this->notificationService->sendErrorNotification(
                    $this->user,
                    'активації кредиту',
                    $errorMessage
                );
            }

        } catch (\Exception $e) {
            $this->notificationService->sendErrorNotification(
                $this->user,
                'активації кредиту',
                'Технічна помилка: '.$e->getMessage()
            );
        }
    }
}
