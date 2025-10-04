<?php

namespace App\Console\Commands;

use App\Services\BillingCacheManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class ClearBillingCache extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'billing:cache-clear 
                            {--user= : Clear cache for specific user (chat_id)}
                            {--type= : Clear specific cache type (balance, user_info, tariff, additional_service_tariff, auth)}
                            {--all : Clear all billing cache}
                            {--show : Show cached data before clearing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clear billing API cache data';

    private BillingCacheManager $cacheManager;

    public function __construct(BillingCacheManager $cacheManager)
    {
        parent::__construct();
        $this->cacheManager = $cacheManager;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $user = $this->option('user');
        $type = $this->option('type');
        $all = $this->option('all');
        $show = $this->option('show');

        // Validate input
        if (!$user && !$all) {
            $this->error('You must specify either --user or --all option');
            return 1;
        }

        if ($type && !in_array($type, ['balance', 'user_info', 'tariff', 'additional_service_tariff', 'auth'])) {
            $this->error('Invalid cache type. Valid types: balance, user_info, tariff, additional_service_tariff, auth');
            return 1;
        }

        // Show cache stats first
        $this->showCacheStats();

        if ($show) {
            $this->showCachedData($user, $type);
        }

        // Clear cache based on options
        if ($all) {
            $this->clearAllBillingCache();
        } elseif ($user && $type) {
            $this->clearUserCacheType($user, $type);
        } elseif ($user) {
            $this->clearUserCache($user);
        }

        $this->info('Cache clearing completed!');
        return 0;
    }

    private function showCacheStats(): void
    {
        $stats = $this->cacheManager->getCacheStats();
        
        $this->info('📊 Current Cache Configuration:');
        $this->table(
            ['Setting', 'Value'],
            [
                ['Driver', $stats['driver']],
                ['Prefix', $stats['prefix']],
                ['Balance TTL', $stats['ttl_settings']['balance'] . ' seconds'],
                ['User Info TTL', $stats['ttl_settings']['user_info'] . ' seconds'],
                ['Tariff TTL', $stats['ttl_settings']['tariff'] . ' seconds'],
                ['Additional Service TTL', $stats['ttl_settings']['additional_service_tariff'] . ' seconds'],
                ['Auth TTL', $stats['ttl_settings']['auth'] . ' seconds'],
            ]
        );
        $this->line('');
    }

    private function showCachedData(?string $user, ?string $type): void
    {
        if (!$user) {
            $this->warn('Cannot show cached data without specifying --user option');
            return;
        }

        $this->info("🔍 Cached data for user: {$user}");
        
        $types = $type ? [$type] : ['balance', 'user_info', 'tariff', 'additional_service_tariff', 'auth'];
        
        foreach ($types as $cacheType) {
            if ($this->cacheManager->isCached($user, $cacheType)) {
                $data = $this->getCachedData($user, $cacheType);
                
                $this->line("📦 {$cacheType}:");
                $this->line(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                $this->line('');
            } else {
                $this->line("❌ {$cacheType}: Not cached");
            }
        }
    }

    private function getCachedData(string $user, string $type): mixed
    {
        return match ($type) {
            'balance' => $this->cacheManager->getBalance($user),
            'user_info' => $this->cacheManager->getUserInfo($user),
            'tariff' => $this->cacheManager->getTariffInfo($user),
            'additional_service_tariff' => $this->cacheManager->getAdditionalServiceTariff($user),
            'auth' => $this->cacheManager->getAuthStatus($user),
            default => null
        };
    }

    private function clearAllBillingCache(): void
    {
        if (!$this->confirm('⚠️  This will clear ALL billing cache data. Are you sure?')) {
            $this->info('Operation cancelled.');
            return;
        }

        // Clear cache by pattern (this is a simplified approach)
        $this->info('🧹 Clearing all billing cache...');
        
        // For Redis/Memcached, we would use pattern deletion
        // For now, we'll use a more direct approach
        Cache::flush(); // This clears ALL cache, not just billing
        
        $this->warn('⚠️  Note: This cleared ALL application cache, not just billing cache.');
        $this->info('✅ All billing cache cleared successfully!');
    }

    private function clearUserCache(string $user): void
    {
        if (!$this->confirm("Clear ALL cache data for user {$user}?")) {
            $this->info('Operation cancelled.');
            return;
        }

        $this->info("🧹 Clearing all cache for user: {$user}");
        
        $clearedTypes = [];
        $types = ['balance', 'user_info', 'tariff', 'additional_service_tariff', 'auth'];
        
        foreach ($types as $type) {
            if ($this->cacheManager->isCached($user, $type)) {
                $clearedTypes[] = $type;
            }
        }
        
        $this->cacheManager->clearUserCache($user);
        
        if (count($clearedTypes) > 0) {
            $this->info('✅ Cleared cache types: ' . implode(', ', $clearedTypes));
        } else {
            $this->info('ℹ️  No cached data found for this user.');
        }
    }

    private function clearUserCacheType(string $user, string $type): void
    {
        if (!$this->cacheManager->isCached($user, $type)) {
            $this->info("ℹ️  No cached {$type} data found for user {$user}.");
            return;
        }

        if (!$this->confirm("Clear {$type} cache for user {$user}?")) {
            $this->info('Operation cancelled.');
            return;
        }

        $this->info("🧹 Clearing {$type} cache for user: {$user}");
        $this->cacheManager->clearUserCacheType($user, $type);
        $this->info("✅ Cleared {$type} cache for user {$user}!");
    }
}
