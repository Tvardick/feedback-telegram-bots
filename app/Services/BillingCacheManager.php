<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class BillingCacheManager
{
    private const CACHE_PREFIX = 'billing_api';

    // Cache TTL in seconds
    private const BALANCE_TTL = 300; // 5 minutes

    private const USER_INFO_TTL = 3600; // 1 hour

    private const TARIFF_TTL = 1800; // 30 minutes

    private const ADDITIONAL_SERVICE_TARIFF_TTL = 1800; // 30 minutes

    private const AUTH_TTL = 600; // 10 minutes

    public function __construct(
        private BillingDataValidator $validator
    ) {}

    /**
     * Get balance from cache
     */
    public function getBalance(string $chatId): ?array
    {
        return Cache::get($this->getBalanceKey($chatId));
    }

    /**
     * Store balance in cache
     */
    public function storeBalance(string $chatId, array $data): void
    {
        $validatedData = $this->validator->validateAndClean($data);

        if ($validatedData === null) {
            return;
        }

        Cache::put(
            $this->getBalanceKey($chatId),
            $validatedData,
            self::BALANCE_TTL
        );
    }

    /**
     * Get user info from cache
     */
    public function getUserInfo(string $chatId): ?array
    {
        return Cache::get($this->getUserInfoKey($chatId));
    }

    /**
     * Store user info in cache
     */
    public function storeUserInfo(string $chatId, array $data): void
    {
        $validatedData = $this->validator->validateAndClean($data);

        if ($validatedData === null) {
            return;
        }

        Cache::put(
            $this->getUserInfoKey($chatId),
            $validatedData,
            self::USER_INFO_TTL
        );
    }

    /**
     * Get tariff info from cache
     */
    public function getTariffInfo(string $chatId): ?array
    {
        return Cache::get($this->getTariffKey($chatId));
    }

    /**
     * Store tariff info in cache
     */
    public function storeTariffInfo(string $chatId, array $data): void
    {
        $validatedData = $this->validator->validateAndClean($data);

        if ($validatedData === null) {
            return;
        }

        Cache::put(
            $this->getTariffKey($chatId),
            $validatedData,
            self::TARIFF_TTL
        );
    }

    /**
     * Get additional service tariff from cache
     */
    public function getAdditionalServiceTariff(string $chatId): ?array
    {
        return Cache::get($this->getAdditionalServiceTariffKey($chatId));
    }

    /**
     * Store additional service tariff in cache
     */
    public function storeAdditionalServiceTariff(string $chatId, array $data): void
    {
        $validatedData = $this->validator->validateAndClean($data);

        if ($validatedData === null) {
            return;
        }

        Cache::put(
            $this->getAdditionalServiceTariffKey($chatId),
            $validatedData,
            self::ADDITIONAL_SERVICE_TARIFF_TTL
        );
    }

    /**
     * Get auth status from cache
     */
    public function getAuthStatus(string $chatId): ?array
    {
        return Cache::get($this->getAuthKey($chatId));
    }

    /**
     * Store auth status in cache
     */
    public function storeAuthStatus(string $chatId, array $data): void
    {
        $validatedData = $this->validator->validateAndClean($data);

        if ($validatedData === null) {
            return;
        }

        Cache::put(
            $this->getAuthKey($chatId),
            $validatedData,
            self::AUTH_TTL
        );
    }

    /**
     * Clear all cache for specific user
     */
    public function clearUserCache(string $chatId): void
    {
        $keys = [
            $this->getBalanceKey($chatId),
            $this->getUserInfoKey($chatId),
            $this->getTariffKey($chatId),
            $this->getAdditionalServiceTariffKey($chatId),
            $this->getAuthKey($chatId),
        ];

        foreach ($keys as $key) {
            Cache::forget($key);
        }
    }

    /**
     * Clear specific cache type for user
     */
    public function clearUserCacheType(string $chatId, string $type): void
    {
        $key = match ($type) {
            'balance' => $this->getBalanceKey($chatId),
            'user_info' => $this->getUserInfoKey($chatId),
            'tariff' => $this->getTariffKey($chatId),
            'additional_service_tariff' => $this->getAdditionalServiceTariffKey($chatId),
            'auth' => $this->getAuthKey($chatId),
            default => null
        };

        if ($key) {
            Cache::forget($key);
        }
    }

    /**
     * Check if data is cached
     */
    public function isCached(string $chatId, string $type): bool
    {
        $key = match ($type) {
            'balance' => $this->getBalanceKey($chatId),
            'user_info' => $this->getUserInfoKey($chatId),
            'tariff' => $this->getTariffKey($chatId),
            'additional_service_tariff' => $this->getAdditionalServiceTariffKey($chatId),
            'auth' => $this->getAuthKey($chatId),
            default => null
        };

        return $key ? Cache::has($key) : false;
    }

    /**
     * Get cache statistics
     */
    public function getCacheStats(): array
    {
        // This would typically require Redis or Memcached specific commands
        // For now, return basic info
        return [
            'driver' => config('cache.default'),
            'prefix' => self::CACHE_PREFIX,
            'ttl_settings' => [
                'balance' => self::BALANCE_TTL,
                'user_info' => self::USER_INFO_TTL,
                'tariff' => self::TARIFF_TTL,
                'additional_service_tariff' => self::ADDITIONAL_SERVICE_TARIFF_TTL,
                'auth' => self::AUTH_TTL,
            ],
        ];
    }

    /**
     * Warm up cache for user (preload common data)
     */
    public function warmUpUserCache(string $chatId, array $userData): void
    {
        // Store multiple data types at once if available
        if (isset($userData['balance']) && is_array($userData['balance'])) {
            $this->storeBalance($chatId, $userData['balance']);
        }

        if (isset($userData['user_info']) && is_array($userData['user_info'])) {
            $this->storeUserInfo($chatId, $userData['user_info']);
        }

        if (isset($userData['tariff']) && is_array($userData['tariff'])) {
            $this->storeTariffInfo($chatId, $userData['tariff']);
        }

        if (isset($userData['additional_service_tariff']) && is_array($userData['additional_service_tariff'])) {
            $this->storeAdditionalServiceTariff($chatId, $userData['additional_service_tariff']);
        }
    }

    /**
     * Generate cache keys
     */
    private function getBalanceKey(string $chatId): string
    {
        return sprintf('%s:balance:%s', self::CACHE_PREFIX, $chatId);
    }

    private function getUserInfoKey(string $chatId): string
    {
        return sprintf('%s:user_info:%s', self::CACHE_PREFIX, $chatId);
    }

    private function getTariffKey(string $chatId): string
    {
        return sprintf('%s:tariff:%s', self::CACHE_PREFIX, $chatId);
    }

    private function getAdditionalServiceTariffKey(string $chatId): string
    {
        return sprintf('%s:additional_service_tariff:%s', self::CACHE_PREFIX, $chatId);
    }

    private function getAuthKey(string $chatId): string
    {
        return sprintf('%s:auth:%s', self::CACHE_PREFIX, $chatId);
    }

    /**
     * Invalidate cache by pattern (useful for bulk operations)
     */
    public function invalidateByPattern(string $pattern): void
    {
        // This implementation depends on cache driver
        // For Redis, we could use SCAN + DEL
        // For file cache, we'd need to scan directory
        // For now, this is a placeholder
    }

    /**
     * Get cache key TTL remaining
     */
    public function getTtlRemaining(string $chatId, string $type): ?int
    {
        $key = match ($type) {
            'balance' => $this->getBalanceKey($chatId),
            'user_info' => $this->getUserInfoKey($chatId),
            'tariff' => $this->getTariffKey($chatId),
            'additional_service_tariff' => $this->getAdditionalServiceTariffKey($chatId),
            'auth' => $this->getAuthKey($chatId),
            default => null
        };

        // This would need cache driver specific implementation
        // Redis: TTL command
        // Memcached: doesn't support TTL queries
        // File: check file modification time

        return null; // Placeholder
    }
}
