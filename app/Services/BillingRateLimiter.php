<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class BillingRateLimiter
{
    private const CACHE_PREFIX = 'billing_rate_limit';
    
    // Rate limiting rules (requests per time window)
    private const AUTH_LIMIT = 5; // 5 auth attempts per hour
    private const AUTH_WINDOW = 3600; // 1 hour
    
    private const GENERAL_LIMIT = 60; // 60 requests per hour per user
    private const GENERAL_WINDOW = 3600; // 1 hour
    
    private const BURST_LIMIT = 10; // 10 requests per minute (burst protection)
    private const BURST_WINDOW = 60; // 1 minute

    /**
     * Check authentication rate limit
     */
    public function checkAuthRateLimit(string $chatId): void
    {
        $key = $this->getAuthLimitKey($chatId);
        $attempts = Cache::get($key, 0);
        
        if ($attempts >= self::AUTH_LIMIT) {
            Log::warning('Authentication rate limit exceeded', [
                'chat_id' => $chatId,
                'attempts' => $attempts,
                'limit' => self::AUTH_LIMIT
            ]);
            
            throw new \Exception('Too many authentication attempts. Please try again later.');
        }
        
        // Increment counter
        Cache::put($key, $attempts + 1, self::AUTH_WINDOW);
    }

    /**
     * Check general API rate limit
     */
    public function checkGeneralRateLimit(string $chatId): void
    {
        // Check hourly limit
        $this->checkHourlyLimit($chatId);
        
        // Check burst limit
        $this->checkBurstLimit($chatId);
    }

    /**
     * Check hourly rate limit
     */
    private function checkHourlyLimit(string $chatId): void
    {
        $key = $this->getGeneralLimitKey($chatId);
        $requests = Cache::get($key, 0);
        
        if ($requests >= self::GENERAL_LIMIT) {
            Log::warning('General rate limit exceeded', [
                'chat_id' => $chatId,
                'requests' => $requests,
                'limit' => self::GENERAL_LIMIT
            ]);
            
            throw new \Exception('Rate limit exceeded. Please try again later.');
        }
        
        // Increment counter
        Cache::put($key, $requests + 1, self::GENERAL_WINDOW);
    }

    /**
     * Check burst rate limit (short-term)
     */
    private function checkBurstLimit(string $chatId): void
    {
        $key = $this->getBurstLimitKey($chatId);
        $requests = Cache::get($key, 0);
        
        if ($requests >= self::BURST_LIMIT) {
            Log::warning('Burst rate limit exceeded', [
                'chat_id' => $chatId,
                'requests' => $requests,
                'limit' => self::BURST_LIMIT
            ]);
            
            throw new \Exception('Too many requests. Please slow down.');
        }
        
        // Increment counter
        Cache::put($key, $requests + 1, self::BURST_WINDOW);
    }

    /**
     * Check if user is currently rate limited
     */
    public function isRateLimited(string $chatId, string $type = 'general'): bool
    {
        $key = match ($type) {
            'auth' => $this->getAuthLimitKey($chatId),
            'general' => $this->getGeneralLimitKey($chatId),
            'burst' => $this->getBurstLimitKey($chatId),
            default => $this->getGeneralLimitKey($chatId)
        };
        
        $limit = match ($type) {
            'auth' => self::AUTH_LIMIT,
            'general' => self::GENERAL_LIMIT,
            'burst' => self::BURST_LIMIT,
            default => self::GENERAL_LIMIT
        };
        
        $current = Cache::get($key, 0);
        return $current >= $limit;
    }

    /**
     * Get remaining requests for user
     */
    public function getRemainingRequests(string $chatId, string $type = 'general'): int
    {
        $key = match ($type) {
            'auth' => $this->getAuthLimitKey($chatId),
            'general' => $this->getGeneralLimitKey($chatId),
            'burst' => $this->getBurstLimitKey($chatId),
            default => $this->getGeneralLimitKey($chatId)
        };
        
        $limit = match ($type) {
            'auth' => self::AUTH_LIMIT,
            'general' => self::GENERAL_LIMIT,
            'burst' => self::BURST_LIMIT,
            default => self::GENERAL_LIMIT
        };
        
        $current = Cache::get($key, 0);
        return max(0, $limit - $current);
    }

    /**
     * Reset rate limit for user (admin function)
     */
    public function resetRateLimit(string $chatId, string $type = 'all'): void
    {
        if ($type === 'all') {
            Cache::forget($this->getAuthLimitKey($chatId));
            Cache::forget($this->getGeneralLimitKey($chatId));
            Cache::forget($this->getBurstLimitKey($chatId));
        } else {
            $key = match ($type) {
                'auth' => $this->getAuthLimitKey($chatId),
                'general' => $this->getGeneralLimitKey($chatId),
                'burst' => $this->getBurstLimitKey($chatId),
                default => null
            };
            
            if ($key) {
                Cache::forget($key);
            }
        }
        
        Log::info('Rate limit reset', [
            'chat_id' => $chatId,
            'type' => $type
        ]);
    }

    /**
     * Get rate limit status for user
     */
    public function getRateLimitStatus(string $chatId): array
    {
        return [
            'auth' => [
                'current' => Cache::get($this->getAuthLimitKey($chatId), 0),
                'limit' => self::AUTH_LIMIT,
                'remaining' => $this->getRemainingRequests($chatId, 'auth'),
                'window_seconds' => self::AUTH_WINDOW,
                'is_limited' => $this->isRateLimited($chatId, 'auth')
            ],
            'general' => [
                'current' => Cache::get($this->getGeneralLimitKey($chatId), 0),
                'limit' => self::GENERAL_LIMIT,
                'remaining' => $this->getRemainingRequests($chatId, 'general'),
                'window_seconds' => self::GENERAL_WINDOW,
                'is_limited' => $this->isRateLimited($chatId, 'general')
            ],
            'burst' => [
                'current' => Cache::get($this->getBurstLimitKey($chatId), 0),
                'limit' => self::BURST_LIMIT,
                'remaining' => $this->getRemainingRequests($chatId, 'burst'),
                'window_seconds' => self::BURST_WINDOW,
                'is_limited' => $this->isRateLimited($chatId, 'burst')
            ]
        ];
    }

    /**
     * Block user temporarily (emergency function)
     */
    public function blockUser(string $chatId, int $duration = 3600): void
    {
        $key = $this->getBlockKey($chatId);
        Cache::put($key, true, $duration);
        
        Log::warning('User temporarily blocked', [
            'chat_id' => $chatId,
            'duration_seconds' => $duration
        ]);
    }

    /**
     * Check if user is blocked
     */
    public function isUserBlocked(string $chatId): bool
    {
        return Cache::has($this->getBlockKey($chatId));
    }

    /**
     * Unblock user (admin function)
     */
    public function unblockUser(string $chatId): void
    {
        Cache::forget($this->getBlockKey($chatId));
        
        Log::info('User unblocked', [
            'chat_id' => $chatId
        ]);
    }

    /**
     * Get global rate limiting statistics
     */
    public function getGlobalStats(): array
    {
        // This would require scanning cache keys or maintaining counters
        // Implementation depends on cache driver capabilities
        return [
            'limits' => [
                'auth_per_hour' => self::AUTH_LIMIT,
                'general_per_hour' => self::GENERAL_LIMIT,
                'burst_per_minute' => self::BURST_LIMIT
            ],
            'windows' => [
                'auth' => self::AUTH_WINDOW,
                'general' => self::GENERAL_WINDOW,
                'burst' => self::BURST_WINDOW
            ]
        ];
    }

    /**
     * Generate cache keys
     */
    private function getAuthLimitKey(string $chatId): string
    {
        return sprintf('%s:auth:%s:%s', self::CACHE_PREFIX, $chatId, $this->getHourWindow());
    }

    private function getGeneralLimitKey(string $chatId): string
    {
        return sprintf('%s:general:%s:%s', self::CACHE_PREFIX, $chatId, $this->getHourWindow());
    }

    private function getBurstLimitKey(string $chatId): string
    {
        return sprintf('%s:burst:%s:%s', self::CACHE_PREFIX, $chatId, $this->getMinuteWindow());
    }

    private function getBlockKey(string $chatId): string
    {
        return sprintf('%s:block:%s', self::CACHE_PREFIX, $chatId);
    }

    /**
     * Get current hour window (for time-based keys)
     */
    private function getHourWindow(): string
    {
        return date('Y-m-d-H');
    }

    /**
     * Get current minute window (for burst protection)
     */
    private function getMinuteWindow(): string
    {
        return date('Y-m-d-H-i');
    }
}