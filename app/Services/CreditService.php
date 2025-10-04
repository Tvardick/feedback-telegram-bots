<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;

class CreditService
{
    public function __construct(
        private readonly BillingApiFacade $billingFacade,
    ) {}

    /**
     * Get credit information for user
     */
    public function getCreditInfo(User $user): array
    {
        try {
            // Check if user has authenticated account
            if (! $user || ! $user->hasAccount()) {
                return [
                    'error' => 'User authentication required',
                    'credit_available' => false,
                ];
            }

            // Check credit availability using correct API keys
            $creditCheckInfo = $this->billingFacade->checkCredit($user->telegram_chat_id);
            
            Log::debug('Credit check result', [
                'user_id' => $user->id,
                'credit_allow' => $creditCheckInfo['credit_allow'] ?? 'false',
                'days' => $creditCheckInfo['days'] ?? 0
            ]);

            return [
                'credit_available' => ($creditCheckInfo['credit_allow'] ?? 'false') === 'true',
                'days_available' => intval($creditCheckInfo['days'] ?? 0),
                'raw_response' => $creditCheckInfo,
            ];

        } catch (\Exception $e) {
            Log::error('Failed to get credit info', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'error' => 'Failed to check credit availability',
                'credit_available' => false,
            ];
        }
    }

    /**
     * Activate credit for user
     */
    public function activateCredit(User $user): array
    {
        try {
            // Check if user has authenticated account
            if (! $user || ! $user->hasAccount()) {
                return [
                    'success' => false,
                    'error' => 'User authentication required',
                ];
            }

            // Activate credit directly via API
            $creditResult = $this->billingFacade->getCreditInfo($user->telegram_chat_id);
            
            Log::debug('Credit activation result', [
                'user_id' => $user->id,
                'credit_set' => $creditResult['credit_set'] ?? 'false',
                'days' => $creditResult['days'] ?? 0,
                'has_error' => isset($creditResult['error'])
            ]);

            if (isset($creditResult['error'])) {
                return [
                    'success' => false,
                    'error' => $creditResult['error'],
                ];
            }

            $creditActivated = ($creditResult['credit_set'] ?? 'false') === 'true';
            $daysGranted = intval($creditResult['days'] ?? 7);

            return [
                'success' => $creditActivated,
                'credit_activated' => $creditActivated,
                'days_granted' => $daysGranted,
                'raw_response' => $creditResult,
            ];

        } catch (\Exception $e) {
            Log::error('Failed to activate credit', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => 'Failed to activate credit due to technical error',
            ];
        }
    }

    /**
     * Check if user should see credit button based on balance and availability
     */
    public function shouldShowCreditButton(User $user): bool
    {
        try {
            if (! $user || ! $user->hasAccount()) {
                return false;
            }

            $creditInfo = $this->getCreditInfo($user);
            
            // Show button only if credit is available from billing API
            return $creditInfo['credit_available'] ?? false;

        } catch (\Exception $e) {
            Log::debug('Could not determine credit button visibility', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            
            return false;
        }
    }
}