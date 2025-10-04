<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class BillingMetricsCollector
{
    private const METRICS_PREFIX = 'billing_metrics';

    private const METRICS_TTL = 86400; // 24 hours

    /**
     * Record API call metrics
     */
    public function recordApiCall(string $operation, float $duration, bool $success): void
    {
        $date = date('Y-m-d');
        $hour = date('H');

        // Daily counters
        $this->incrementCounter("calls:{$operation}:{$date}");
        $this->incrementCounter("calls:total:{$date}");

        // Hourly counters
        $this->incrementCounter("calls:{$operation}:{$date}:{$hour}");
        $this->incrementCounter("calls:total:{$date}:{$hour}");

        // Success/failure tracking
        $status = $success ? 'success' : 'failure';
        $this->incrementCounter("calls:{$operation}:{$status}:{$date}");
        $this->incrementCounter("calls:total:{$status}:{$date}");

        // Response time tracking
        $this->recordResponseTime($operation, $duration, $date);

        // Error rate tracking
        if (! $success) {
            $this->incrementCounter("errors:{$operation}:{$date}");
            $this->incrementCounter("errors:total:{$date}");
        }

        Log::debug('API call metrics recorded', [
            'operation' => $operation,
            'duration_ms' => round($duration * 1000, 2),
            'success' => $success,
            'date' => $date,
            'hour' => $hour,
        ]);
    }

    /**
     * Record cache hit
     */
    public function recordCacheHit(string $type): void
    {
        $date = date('Y-m-d');
        $hour = date('H');

        $this->incrementCounter("cache:hits:{$type}:{$date}");
        $this->incrementCounter("cache:hits:total:{$date}");
        $this->incrementCounter("cache:hits:{$type}:{$date}:{$hour}");
        $this->incrementCounter("cache:hits:total:{$date}:{$hour}");
    }

    /**
     * Record cache miss
     */
    public function recordCacheMiss(string $type): void
    {
        $date = date('Y-m-d');
        $hour = date('H');

        $this->incrementCounter("cache:misses:{$type}:{$date}");
        $this->incrementCounter("cache:misses:total:{$date}");
        $this->incrementCounter("cache:misses:{$type}:{$date}:{$hour}");
        $this->incrementCounter("cache:misses:total:{$date}:{$hour}");
    }

    /**
     * Record rate limit hit
     */
    public function recordRateLimitHit(string $chatId, string $type): void
    {
        $date = date('Y-m-d');
        $hour = date('H');

        $this->incrementCounter("rate_limits:{$type}:{$date}");
        $this->incrementCounter("rate_limits:total:{$date}");
        $this->incrementCounter("rate_limits:{$type}:{$date}:{$hour}");

        Log::info('Rate limit hit recorded', [
            'chat_id' => $chatId,
            'type' => $type,
            'date' => $date,
            'hour' => $hour,
        ]);
    }

    /**
     * Get API call statistics
     *
     * @return array<string,mixed>
     */
    public function getApiCallStats(?string $date = null, ?string $operation = null): array
    {
        $date = $date ?: date('Y-m-d');

        if ($operation) {
            return [
                'operation' => $operation,
                'date' => $date,
                'total_calls' => $this->getCounter("calls:{$operation}:{$date}"),
                'successful_calls' => $this->getCounter("calls:{$operation}:success:{$date}"),
                'failed_calls' => $this->getCounter("calls:{$operation}:failure:{$date}"),
                'error_rate' => $this->calculateErrorRate($operation, $date),
                'avg_response_time' => $this->getAverageResponseTime($operation, $date),
                'hourly_distribution' => $this->getHourlyDistribution($operation, $date),
            ];
        }

        return [
            'date' => $date,
            'total_calls' => $this->getCounter("calls:total:{$date}"),
            'successful_calls' => $this->getCounter("calls:total:success:{$date}"),
            'failed_calls' => $this->getCounter("calls:total:failure:{$date}"),
            'error_rate' => $this->calculateErrorRate('total', $date),
            'operations' => $this->getOperationBreakdown($date),
        ];
    }

    /**
     * Get cache statistics
     *
     * @return array<string,mixed>
     */
    public function getCacheStats(?string $date = null): array
    {
        $date = $date ?: date('Y-m-d');

        $hits = $this->getCounter("cache:hits:total:{$date}");
        $misses = $this->getCounter("cache:misses:total:{$date}");
        $total = $hits + $misses;

        return [
            'date' => $date,
            'hits' => $hits,
            'misses' => $misses,
            'total_requests' => $total,
            'hit_rate' => $total > 0 ? round(($hits / $total) * 100, 2) : 0,
            'types' => [
                'balance' => [
                    'hits' => $this->getCounter("cache:hits:balance:{$date}"),
                    'misses' => $this->getCounter("cache:misses:balance:{$date}"),
                ],
                'user_info' => [
                    'hits' => $this->getCounter("cache:hits:user_info:{$date}"),
                    'misses' => $this->getCounter("cache:misses:user_info:{$date}"),
                ],
                'tariff' => [
                    'hits' => $this->getCounter("cache:hits:tariff:{$date}"),
                    'misses' => $this->getCounter("cache:misses:tariff:{$date}"),
                ],
            ],
        ];
    }

    /**
     * Get rate limiting statistics
     *
     * @return array<string,mixed>
     */
    public function getRateLimitStats(?string $date = null): array
    {
        $date = $date ?: date('Y-m-d');

        return [
            'date' => $date,
            'total_rate_limits' => $this->getCounter("rate_limits:total:{$date}"),
            'types' => [
                'auth' => $this->getCounter("rate_limits:auth:{$date}"),
                'general' => $this->getCounter("rate_limits:general:{$date}"),
                'burst' => $this->getCounter("rate_limits:burst:{$date}"),
            ],
            'hourly_distribution' => $this->getRateLimitHourlyDistribution($date),
        ];
    }

    /**
     * Get performance metrics summary
     *
     * @return array<string,mixed>
     */
    public function getPerformanceSummary(?string $date = null): array
    {
        $date = $date ?: date('Y-m-d');

        return [
            'api_calls' => $this->getApiCallStats($date),
            'cache' => $this->getCacheStats($date),
            'rate_limits' => $this->getRateLimitStats($date),
            'system_health' => $this->getSystemHealthMetrics($date),
        ];
    }

    /**
     * Export metrics for external monitoring systems
     */
    public function exportMetrics(string $format = 'json', ?string $date = null): string
    {
        $date = $date ?: date('Y-m-d');
        $metrics = $this->getPerformanceSummary($date);

        return match ($format) {
            'json' => json_encode($metrics, JSON_PRETTY_PRINT),
            'prometheus' => $this->formatPrometheus($metrics),
            default => json_encode($metrics, JSON_PRETTY_PRINT)
        };
    }

    /**
     * Clear old metrics (cleanup function)
     */
    public function clearOldMetrics(int $daysToKeep = 30): int
    {
        $cleared = 0;
        $cutoffDate = date('Y-m-d', strtotime("-{$daysToKeep} days"));

        // This would need cache driver specific implementation
        // For now, return 0 as placeholder

        Log::info('Metrics cleanup completed', [
            'cutoff_date' => $cutoffDate,
            'days_kept' => $daysToKeep,
            'metrics_cleared' => $cleared,
        ]);

        return $cleared;
    }

    /**
     * Helper methods
     */
    private function incrementCounter(string $key): void
    {
        $fullKey = $this->getMetricsKey($key);
        $current = Cache::get($fullKey, 0);
        Cache::put($fullKey, $current + 1, self::METRICS_TTL);
    }

    private function getCounter(string $key): int
    {
        return Cache::get($this->getMetricsKey($key), 0);
    }

    private function recordResponseTime(string $operation, float $duration, string $date): void
    {
        $key = $this->getMetricsKey("response_times:{$operation}:{$date}");
        $times = Cache::get($key, []);
        $times[] = $duration;

        // Keep only last 1000 response times to prevent memory issues
        if (count($times) > 1000) {
            $times = array_slice($times, -1000);
        }

        Cache::put($key, $times, self::METRICS_TTL);
    }

    private function getAverageResponseTime(string $operation, string $date): float
    {
        $key = $this->getMetricsKey("response_times:{$operation}:{$date}");
        $times = Cache::get($key, []);

        if (empty($times)) {
            return 0.0;
        }

        return round(array_sum($times) / count($times), 4);
    }

    private function calculateErrorRate(string $operation, string $date): float
    {
        $total = $this->getCounter("calls:{$operation}:{$date}");
        $errors = $this->getCounter("calls:{$operation}:failure:{$date}");

        return $total > 0 ? round(($errors / $total) * 100, 2) : 0;
    }

    /**
     * @return array<<missing>, int>
     */
    private function getHourlyDistribution(string $operation, string $date): array
    {
        $distribution = [];

        for ($hour = 0; $hour < 24; $hour++) {
            $h = str_pad($hour, 2, '0', STR_PAD_LEFT);
            $distribution[$h] = $this->getCounter("calls:{$operation}:{$date}:{$h}");
        }

        return $distribution;
    }

    private function getRateLimitHourlyDistribution(string $date): array
    {
        $distribution = [];

        for ($hour = 0; $hour < 24; $hour++) {
            $h = str_pad($hour, 2, '0', STR_PAD_LEFT);
            $distribution[$h] = $this->getCounter("rate_limits:total:{$date}:{$h}");
        }

        return $distribution;
    }

    private function getOperationBreakdown(string $date): array
    {
        $operations = ['auth', 'balance', 'user_info', 'tariff', 'credit', 'logout', 'check_auth'];
        $breakdown = [];

        foreach ($operations as $operation) {
            $breakdown[$operation] = [
                'total' => $this->getCounter("calls:{$operation}:{$date}"),
                'success' => $this->getCounter("calls:{$operation}:success:{$date}"),
                'failure' => $this->getCounter("calls:{$operation}:failure:{$date}"),
                'error_rate' => $this->calculateErrorRate($operation, $date),
            ];
        }

        return $breakdown;
    }

    private function getSystemHealthMetrics(string $date): array
    {
        $totalCalls = $this->getCounter("calls:total:{$date}");
        $totalErrors = $this->getCounter("errors:total:{$date}");
        $totalRateLimits = $this->getCounter("rate_limits:total:{$date}");

        return [
            'overall_error_rate' => $totalCalls > 0 ? round(($totalErrors / $totalCalls) * 100, 2) : 0,
            'rate_limit_hit_rate' => $totalCalls > 0 ? round(($totalRateLimits / $totalCalls) * 100, 2) : 0,
            'total_requests' => $totalCalls,
            'health_score' => $this->calculateHealthScore($totalCalls, $totalErrors, $totalRateLimits),
        ];
    }

    private function calculateHealthScore(int $totalCalls, int $totalErrors, int $totalRateLimits): int
    {
        if ($totalCalls === 0) {
            return 100;
        }

        $errorRate = ($totalErrors / $totalCalls) * 100;
        $rateLimitRate = ($totalRateLimits / $totalCalls) * 100;

        // Health score: 100 - error_rate - rate_limit_rate
        $score = 100 - $errorRate - $rateLimitRate;

        return max(0, min(100, round($score)));
    }

    private function formatPrometheus(array $metrics): string
    {
        // Basic Prometheus format implementation
        $output = [];

        // API calls metrics
        $output[] = '# HELP billing_api_calls_total Total number of billing API calls';
        $output[] = '# TYPE billing_api_calls_total counter';
        $output[] = 'billing_api_calls_total '.$metrics['api_calls']['total_calls'];

        // Error rate
        $output[] = '# HELP billing_api_error_rate Billing API error rate percentage';
        $output[] = '# TYPE billing_api_error_rate gauge';
        $output[] = 'billing_api_error_rate '.$metrics['api_calls']['error_rate'];

        // Cache hit rate
        $output[] = '# HELP billing_cache_hit_rate Cache hit rate percentage';
        $output[] = '# TYPE billing_cache_hit_rate gauge';
        $output[] = 'billing_cache_hit_rate '.$metrics['cache']['hit_rate'];

        return implode("\n", $output);
    }

    private function getMetricsKey(string $key): string
    {
        return sprintf('%s:%s', self::METRICS_PREFIX, $key);
    }
}
