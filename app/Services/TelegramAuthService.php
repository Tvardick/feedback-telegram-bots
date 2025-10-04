<?php

namespace App\Services;

use App\Enums\UserStatus;
use App\Repositories\Contracts\AuthTokenRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Support\Facades\Log;

class TelegramAuthService
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
        private AuthTokenRepositoryInterface $authRepository,
        private BillingApiFacade $billingApi,
        private TelegramAuthValidator $authValidator
    ) {}

    public function generateAuthUrl(string $chat_id, string $botSource = 'informer'): string
    {
        $authToken = $this->authRepository->generateForChatId($chat_id, ['bot_source' => $botSource]);
        $url = config('app.url').'/telegram-auth?token='.$authToken->token;

        Log::info("Generated Telegram auth URL: {$url}", ['bot_source' => $botSource]);

        return $url;
    }

    public function authenticateUser(string $token, string $login, string $password): array
    {
        $authToken = $this->authValidator->validateToken($token);
        if (! $authToken) {
            return [
                'success' => false,
                'error ' => 'Invalid or expired token',
            ];
        }

        $validationErrors = $this->authValidator->validateAuthData($login, $password);

        if (! empty($validationErrors)) {
            return [
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validationErrors,
            ];
        }

        $chat_id = $authToken->telegram_chat_id;
        $credentials = $this->authValidator->sanitizeInput($login, $password);
        $authData = "{$credentials['login']} {$credentials['password']}";

        try {
            $billingResult = $this->billingApi->authenticateUser($chat_id, $authData);

            if (isset($billingResult['error'])) {
                return [
                    'success' => false,
                    'error' => $billingResult['message'] ?? 'Authentication failed',
                ];
            }

            $this->authRepository->markAsUsed($authToken);
            $this->updateUserStatus($chat_id);

            $user_info = $this->getUserAccountInfo($chat_id);

            Log::info(
                'User authenticated successfully for chat ID',
                ['chat_id' => $chat_id, 'login' => $login]
            );

            return [
                'success' => true,
                'user_info' => $user_info,
            ];

        } catch (\Exception $e) {
            Log::error('Authentication failed for chat ID', [
                'error' => $e->getMessage(), 'chat_id' => $chat_id,
            ]);

            return [
                'success' => false,
                'error' => 'internal_error',
            ];
        }
    }

    public function getUserBalance(string $chat_id): array
    {
        try {
            $balance = $this->billingApi->getUserBalance($chat_id);

            if (isset($balance['error'])) {
                return ['error' => $balance['error']];
            }

            return [
                'balance' => $balance['balance'] ?? 0,
                'currency' => $balance['currency'] ?? 'грн',
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get user balance', [
                'chat_id' => $chat_id,
                'error' => $e->getMessage(),
            ]);

            return ['error' => 'Помилка отримання балансу'];
        }
    }

    public function updateUserStatus(string $chat_id): ?array
    {
        $user = $this->userRepository->findByTelegramId($chat_id);

        if (! $user) {
            throw new \Exception('User not found');
        } elseif ($user->status->isInactive()) {
            return [
                'success' => false,
                'error' => 'User is blocked',
            ];
        }

        $user = $this->userRepository->update($user, [
            'status' => UserStatus::ACTIVE,
            'has_account' => true,
        ]);

        return [
            'success' => true,
            'user' => $user,
        ];

    }

    /**
     * @param  $chat_id  string
     * @return array<string,array>
     */
    public function getUserAccountInfo(string $chat_id): array
    {
        try {
            $balance = $this->billingApi->getUserBalance($chat_id);
            $user_info = $this->billingApi->getUserInfo($chat_id);
            $tariff = $this->billingApi->getTariffInfo($chat_id);
            $additional_service_tariff = $this->billingApi->getAdditionalServiceTariff($chat_id);

            return [
                'balance' => $balance,
                'user_info' => $user_info,
                'tariff' => $tariff,
                'additional_service_tariff' => $additional_service_tariff,
            ];
        } catch (\Exception $e) {
            Log::error('Failed to retrieve user account info', [
                'error' => $e->getMessage(), 'chat_id' => $chat_id,
            ]);

            return [];
        }
    }
}
