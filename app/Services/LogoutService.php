<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\Contracts\AuthTokenRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class LogoutService
{
    public function __construct(
        private readonly AuthTokenRepositoryInterface $authTokenRepository,
        private readonly BillingCacheManager $billingCacheManager,
        private readonly BillingRateLimiter $billingRateLimiter,
        private readonly BillingApiFacade $billingFacade,
        private readonly UserRepositoryInterface $userRepository,
    ) {}

    /**
     * Logout user by invalidating all tokens and clearing cache
     */
    public function logoutUser(User $user): array
    {
        try {
            Log::debug('Starting user logout process', [
                'user_id' => $user->id,
                'chat_id' => $user->telegram_chat_id
            ]);

            // Call API logout to inform billing system
            $apiLogoutResult = $this->performApiLogout($user);

            // Invalidate all pending tokens for this user
            $tokensCleared = $this->invalidateUserTokens($user);

            // Clear any cached user data
            $this->clearUserCache($user);

            // Update user status if needed
            $this->updateUserStatus($user);

            Log::info('User logout completed successfully', [
                'user_id' => $user->id,
                'tokens_invalidated' => $tokensCleared,
                'chat_id' => $user->telegram_chat_id,
                'api_logout_success' => $apiLogoutResult['success'] ?? false,
                'has_account_updated' => !$user->has_account
            ]);

            return [
                'success' => true,
                'message' => "🚪 *Ви успішно вийшли з системи*\n\nВаші дані захищені. Для повторного входу використовуйте команду /login\n\n💡 *Потрібна допомога?* Звертайтеся до нашої служби підтримки.",
                'tokens_invalidated' => $tokensCleared,
                'api_logout_result' => $apiLogoutResult,
            ];

        } catch (\Exception $e) {
            Log::error('Failed to logout user', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'message' => '❌ Виникла помилка при виході з системи. Спробуйте пізніше.',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Perform API logout to inform billing system
     */
    private function performApiLogout(User $user): array
    {
        try {
            Log::debug('Calling API logout', [
                'user_id' => $user->id,
                'chat_id' => $user->telegram_chat_id
            ]);

            $result = $this->billingFacade->logoutUser($user->telegram_chat_id);
            
            Log::debug('API logout result', [
                'user_id' => $user->id,
                'chat_id' => $user->telegram_chat_id,
                'success' => !isset($result['error']),
                'result' => $result
            ]);

            return [
                'success' => !isset($result['error']),
                'result' => $result,
            ];

        } catch (\Exception $e) {
            Log::warning('Failed to perform API logout', [
                'user_id' => $user->id,
                'chat_id' => $user->telegram_chat_id,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Invalidate all pending tokens for the user
     */
    private function invalidateUserTokens(User $user): int
    {
        try {
            return $this->authTokenRepository->invalidateUserTokens($user->telegram_chat_id);
        } catch (\Exception $e) {
            Log::warning('Failed to invalidate user tokens during logout', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            
            return 0;
        }
    }

    /**
     * Clear cached user data
     */
    private function clearUserCache(User $user): void
    {
        try {
            // Use BillingCacheManager to clear all billing-related cache
            $this->billingCacheManager->clearUserCache($user->telegram_chat_id);

            // Clear rate limiting cache
            $this->billingRateLimiter->resetRateLimit($user->telegram_chat_id, 'all');

            // Also clear any additional custom cache keys
            $additionalCacheKeys = [
                "credit_check_{$user->telegram_chat_id}",
                "user_session_{$user->telegram_chat_id}",
            ];

            foreach ($additionalCacheKeys as $key) {
                Cache::forget($key);
            }

            Log::debug('User cache cleared', [
                'user_id' => $user->id,
                'billing_cache_cleared' => true,
                'rate_limit_cleared' => true,
                'additional_cache_keys_cleared' => count($additionalCacheKeys)
            ]);

        } catch (\Exception $e) {
            Log::warning('Failed to clear user cache during logout', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Update user status after logout if needed
     */
    private function updateUserStatus(User $user): void
    {
        try {
            // Update user has_account status to false
            $updateData = [
                'has_account' => false,
            ];

            // Update the user model
            $this->userRepository->update($user, $updateData);
            
            Log::debug('User status updated after logout', [
                'user_id' => $user->id,
                'has_account' => $user->has_account,
                'updated_fields' => array_keys($updateData)
            ]);

        } catch (\Exception $e) {
            Log::warning('Failed to update user status during logout', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
        }
    }
}