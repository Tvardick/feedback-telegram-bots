<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class UserRoleService
{
    public function __construct(
        private readonly TelegramBotService $botService,
    ) {}

    /**
     * Change user role to customer.
     *
     * @param  User  $user  User to update
     * @return array{success: bool, message: string, old_role: UserRole, new_role: UserRole}
     */
    public function changeToCustomer(User $user): array
    {
        $oldRole = $user->role;

        if ($user->role->isCustomer()) {
            return [
                'success' => false,
                'message' => 'Користувач вже має роль клієнта',
                'old_role' => $oldRole,
                'new_role' => $user->role,
            ];
        }

        try {
            $user->update(['role' => UserRole::CUSTOMER]);

            Log::info('User role changed to customer', [
                'user_id' => $user->id,
                'username' => $user->username,
                'old_role' => $oldRole->value,
                'new_role' => UserRole::CUSTOMER->value,
            ]);

            return [
                'success' => true,
                'message' => __('auth.role_customer'),
                'old_role' => $oldRole,
                'new_role' => UserRole::CUSTOMER,
            ];
        } catch (\Exception $e) {
            Log::error('Failed to change user role to customer', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Помилка при зміні ролі: '.$e->getMessage(),
                'old_role' => $oldRole,
                'new_role' => $user->role,
            ];
        }
    }

    /**
     * Change user role to support.
     *
     * @param  User  $user  User to update
     * @param  User|null  $requester  Who is making the request (for permissions)
     * @return array{success: bool, message: string, old_role: UserRole, new_role: UserRole}
     */
    public function changeToSupport(User $user, ?User $requester = null): array
    {
        $oldRole = $user->role;

        // If there's a requester, validate permissions
        if ($requester && ! $this->canChangeRoles($requester)) {
            return [
                'success' => false,
                'message' => 'Недостатньо прав для зміни ролі',
                'old_role' => $oldRole,
                'new_role' => $user->role,
            ];
        }

        if ($user->role->isSupport()) {
            return [
                'success' => false,
                'message' => 'Користувач вже має роль підтримки',
                'old_role' => $oldRole,
                'new_role' => $user->role,
            ];
        }

        try {
            $user->update(['role' => UserRole::SUPPORT]);

            Log::info('User role changed to support', [
                'user_id' => $user->id,
                'username' => $user->username,
                'old_role' => $oldRole->value,
                'new_role' => UserRole::SUPPORT->value,
                'requester_id' => $requester?->id,
            ]);

            return [
                'success' => true,
                'message' => __('auth.role_support'),
                'old_role' => $oldRole,
                'new_role' => UserRole::SUPPORT,
            ];
        } catch (\Exception $e) {
            Log::error('Failed to change user role to support', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'requester_id' => $requester?->id,
            ]);

            return [
                'success' => false,
                'message' => 'Помилка при зміні ролі: '.$e->getMessage(),
                'old_role' => $oldRole,
                'new_role' => $user->role,
            ];
        }
    }

    /**
     * Get user role information.
     *
     * @return array{role: UserRole, role_name: string, permissions: array}
     */
    public function getUserRoleInfo(User $user): array
    {
        return [
            'role' => $user->role,
            'role_name' => match ($user->role) {
                UserRole::CUSTOMER => 'Клієнт',
                UserRole::SUPPORT => 'Підтримка',
                UserRole::ADMIN => 'Адміністратор',
            },
            'permissions' => [
                'can_start_chat' => $user->role->isCustomer(),
                'can_support_chat' => $user->role->isSupport() && $user->has_access,
                'can_manage_staff' => $user->role->isAdmin(),
                'can_change_roles' => $this->canChangeRoles($user),
            ],
        ];
    }

    /**
     * Check if user can change other users' roles.
     */
    private function canChangeRoles(User $user): bool
    {
        return $user->role->isAdmin();
    }
}
