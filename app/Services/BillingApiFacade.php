<?php

namespace App\Services;

use App\Contracts\BillingApiServiceInterface;
use Illuminate\Support\Facades\Log;

class BillingApiFacade
{
    public function __construct(
        private readonly BillingApiServiceInterface $billingApi,
        private readonly BillingRequestValidator $requestValidator,
        private readonly BillingRateLimiter $rateLimiter,
        private readonly BillingCacheManager $cacheManager,
        private readonly BillingMetricsCollector $metricsCollector
    ) {}

    /**
     * Authenticate user with rate limiting and validation
     */
    public function authenticateUser(string $chat_id, string $authData): array
    {
        $startTime = microtime(true);

        try {
            // Validate input
            $this->requestValidator->validateAuthRequest($chat_id, $authData);

            // Check rate limits
            $this->rateLimiter->checkAuthRateLimit($chat_id);

            // Call API
            $result = $this->billingApi->authUser($chat_id, $authData);

            // Record metrics
            $this->metricsCollector->recordApiCall('auth', microtime(true) - $startTime, true);

            Log::info('User authentication attempt', [
                'chat_id' => $chat_id,
                'success' => ! isset($result['error']),
                'duration_ms' => round((microtime(true) - $startTime) * 1000, 2),
            ]);

            return $result;

        } catch (\Exception $e) {
            $this->metricsCollector->recordApiCall('auth', microtime(true) - $startTime, false);

            Log::error('Authentication failed', [
                'chat_id' => $chat_id,
                'error' => $e->getMessage(),
                'duration_ms' => round((microtime(true) - $startTime) * 1000, 2),
            ]);

            return [
                'error' => true,
                'message' => 'Authentication failed',
                'details' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get user balance with caching
     */
    public function getUserBalance(string $chat_id): array
    {
        $cacheKey = "billing_balance_{$chat_id}";
        $startTime = microtime(true);

        try {
            // Validate input
            $this->requestValidator->validateChatId($chat_id);

            // Check cache first
            if ($cached = $this->cacheManager->getBalance($chat_id)) {
                $this->metricsCollector->recordCacheHit('balance');

                // Handle legacy cached data with code/msg structure
                if (isset($cached['code']) && $cached['code'] === '200' && isset($cached['msg'])) {
                    return is_array($cached['msg']) ? $cached['msg'] : [];
                }

                return $cached;
            }

            // Check rate limits
            $this->rateLimiter->checkGeneralRateLimit($chat_id);

            // Call API
            $result = $this->billingApi->getBalance($chat_id);

            // Cache successful results
            if (! isset($result['error'])) {
                $this->cacheManager->storeBalance($chat_id, $result);
            }

            $this->metricsCollector->recordApiCall('balance', microtime(true) - $startTime, ! isset($result['error']));

            return $result;

        } catch (\Exception $e) {
            $this->metricsCollector->recordApiCall('balance', microtime(true) - $startTime, false);

            Log::error('Get balance failed', [
                'chat_id' => $chat_id,
                'error' => $e->getMessage(),
            ]);

            return [
                'error' => true,
                'message' => 'Failed to get balance',
                'details' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get user information with caching
     */
    public function getUserInfo(string $chat_id): array
    {
        $startTime = microtime(true);

        try {
            // Validate input
            $this->requestValidator->validateChatId($chat_id);

            // Check cache first
            $cached = $this->cacheManager->getUserInfo($chat_id);
            if (isset($cached)) {
                $this->metricsCollector->recordCacheHit('user_info');
                Log::debug('cached user_info', ['User_info' => $cached]);

                // Handle legacy cached data with code/msg structure
                if (isset($cached['code']) && $cached['code'] === '200' && isset($cached['msg'])) {
                    return is_array($cached['msg']) ? $cached['msg'] : [];
                }

                return $cached;
            }

            // Check rate limits
            $this->rateLimiter->checkGeneralRateLimit($chat_id);

            // Call API
            $result = $this->billingApi->getUserInfo($chat_id);

            Log::debug('get renew user_info', ['User_info' => $result]);
            // Cache successful results
            if (! isset($result['error'])) {
                $this->cacheManager->storeUserInfo($chat_id, $result);
            }

            $this->metricsCollector->recordApiCall('user_info', microtime(true) - $startTime, ! isset($result['error']));

            return $result;

        } catch (\Exception $e) {
            $this->metricsCollector->recordApiCall('user_info', microtime(true) - $startTime, false);

            Log::error('Get user info failed', [
                'chat_id' => $chat_id,
                'error' => $e->getMessage(),
            ]);

            return [
                'error' => true,
                'message' => 'Failed to get user info',
                'details' => $e->getMessage(),
            ];
        }
    }

    /**
     * Logout user and clear cache
     */
    public function logoutUser(string $chat_id): array
    {
        $startTime = microtime(true);

        try {
            // Validate input
            $this->requestValidator->validateChatId($chat_id);

            // Call API
            $result = $this->billingApi->logOut($chat_id);

            // Clear cache on successful logout
            if (! isset($result['error'])) {
                $this->cacheManager->clearUserCache($chat_id);
            }

            $this->metricsCollector->recordApiCall('logout', microtime(true) - $startTime, ! isset($result['error']));

            Log::info('User logout', [
                'chat_id' => $chat_id,
                'success' => ! isset($result['error']),
            ]);

            return $result;

        } catch (\Exception $e) {
            $this->metricsCollector->recordApiCall('logout', microtime(true) - $startTime, false);

            Log::error('Logout failed', [
                'chat_id' => $chat_id,
                'error' => $e->getMessage(),
            ]);

            return [
                'error' => true,
                'message' => 'Logout failed',
                'details' => $e->getMessage(),
            ];
        }
    }

    /**
     * Check authentication status
     */
    public function checkAuthentication(string $chat_id): array
    {
        $startTime = microtime(true);

        try {
            // Validate input
            $this->requestValidator->validateChatId($chat_id);

            // Check rate limits
            $this->rateLimiter->checkGeneralRateLimit($chat_id);

            // Call API
            $result = $this->billingApi->checkAuth($chat_id);

            $this->metricsCollector->recordApiCall('check_auth', microtime(true) - $startTime, ! isset($result['error']));

            return $result;

        } catch (\Exception $e) {
            $this->metricsCollector->recordApiCall('check_auth', microtime(true) - $startTime, false);

            return [
                'error' => true,
                'message' => 'Authentication check failed',
                'details' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get tariff information
     */
    public function getTariffInfo(string $chat_id): array
    {
        $startTime = microtime(true);

        try {
            // Validate input
            $this->requestValidator->validateChatId($chat_id);

            // Check cache first
            if ($cached = $this->cacheManager->getTariffInfo($chat_id)) {
                $this->metricsCollector->recordCacheHit('tariff');

                // Handle legacy cached data with code/msg structure
                if (isset($cached['code']) && $cached['code'] === '200' && isset($cached['msg'])) {
                    return is_array($cached['msg']) ? $cached['msg'] : [];
                }

                return $cached;
            }

            // Check rate limits
            $this->rateLimiter->checkGeneralRateLimit($chat_id);

            // Call API
            $result = $this->billingApi->getTariff($chat_id);

            // Cache successful results
            if (! isset($result['error'])) {
                $this->cacheManager->storeTariffInfo($chat_id, $result);
            }

            $this->metricsCollector->recordApiCall('tariff', microtime(true) - $startTime, ! isset($result['error']));

            return $result;

        } catch (\Exception $e) {
            $this->metricsCollector->recordApiCall('tariff', microtime(true) - $startTime, false);

            return [
                'error' => true,
                'message' => 'Failed to get tariff info',
                'details' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get tariff date information
     */
    public function getTariffDate(string $chat_id): array
    {
        $startTime = microtime(true);

        try {
            // Validate input
            $this->requestValidator->validateChatId($chat_id);

            // Check rate limits
            $this->rateLimiter->checkGeneralRateLimit($chat_id);

            // Call API
            $result = $this->billingApi->getTariffDate($chat_id);

            // Record metrics
            $this->metricsCollector->recordApiCall('get_tariff_date', microtime(true) - $startTime, !isset($result['error']));

            return $result;

        } catch (\Exception $e) {
            $this->metricsCollector->recordApiCall('get_tariff_date', microtime(true) - $startTime, false);

            Log::error('Get tariff date failed', [
                'chat_id' => $chat_id,
                'error' => $e->getMessage(),
            ]);

            return [
                'error' => true,
                'message' => 'Failed to get tariff date',
                'details' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get credit information
     */
    public function getCreditInfo(string $chat_id): array
    {
        $startTime = microtime(true);

        try {
            // Validate input
            $this->requestValidator->validateChatId($chat_id);

            // Check rate limits
            $this->rateLimiter->checkGeneralRateLimit($chat_id);

            // Call API
            $result = $this->billingApi->getCredit($chat_id);

            $this->metricsCollector->recordApiCall('credit', microtime(true) - $startTime, ! isset($result['error']));

            return $result;

        } catch (\Exception $e) {
            $this->metricsCollector->recordApiCall('credit', microtime(true) - $startTime, false);

            return [
                'error' => true,
                'message' => 'Failed to get credit info',
                'details' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get additional service tariff information
     */
    public function getAdditionalServiceTariff(string $chat_id): array
    {
        $startTime = microtime(true);

        try {
            // Validate input
            $this->requestValidator->validateChatId($chat_id);

            // Check cache first
            if ($cached = $this->cacheManager->getAdditionalServiceTariff($chat_id)) {
                $this->metricsCollector->recordCacheHit('additional_service_tariff');

                // Handle legacy cached data with code/msg structure
                if (isset($cached['code']) && $cached['code'] === '200' && isset($cached['msg'])) {
                    return is_array($cached['msg']) ? $cached['msg'] : [];
                }

                return $cached;
            }

            // Check rate limits
            $this->rateLimiter->checkGeneralRateLimit($chat_id);

            // Call API
            $result = $this->billingApi->getTariffAdditionalService($chat_id);

            // Cache successful results
            if (! isset($result['error'])) {
                $this->cacheManager->storeAdditionalServiceTariff($chat_id, $result);
            }

            $this->metricsCollector->recordApiCall('additional_service_tariff', microtime(true) - $startTime, ! isset($result['error']));

            return $result;

        } catch (\Exception $e) {
            $this->metricsCollector->recordApiCall('additional_service_tariff', microtime(true) - $startTime, false);

            return [
                'error' => true,
                'message' => 'Failed to get additional service tariff',
                'details' => $e->getMessage(),
            ];
        }
    }

    /**
     * Check credit availability for user
     */
    public function checkCredit(string $chat_id): array
    {
        $startTime = microtime(true);

        try {
            // Validate input
            $this->requestValidator->validateChatId($chat_id);

            // Check rate limits
            $this->rateLimiter->checkGeneralRateLimit($chat_id);

            // Call API
            $result = $this->billingApi->checkCredit($chat_id);

            $this->metricsCollector->recordApiCall('check_credit', microtime(true) - $startTime, ! isset($result['error']));

            Log::debug('Credit availability check', [
                'chat_id' => $chat_id,
                'credit_allow' => $result['credit_allow'] ?? 'false',
                'days' => $result['days'] ?? 0,
                'duration_ms' => round((microtime(true) - $startTime) * 1000, 2),
            ]);

            return $result;

        } catch (\Exception $e) {
            $this->metricsCollector->recordApiCall('check_credit', microtime(true) - $startTime, false);

            Log::error('Credit check failed', [
                'chat_id' => $chat_id,
                'error' => $e->getMessage(),
            ]);

            return [
                'error' => true,
                'message' => 'Failed to check credit availability',
                'details' => $e->getMessage(),
            ];
        }
    }
}
