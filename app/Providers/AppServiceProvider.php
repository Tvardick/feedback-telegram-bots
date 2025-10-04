<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if ($this->app->environment('local')) {
            $this->app->register(\Laravel\Telescope\TelescopeServiceProvider::class);
            $this->app->register(TelescopeServiceProvider::class);
        }

        // Register FeedbackBot services
        $this->app->singleton(\App\Bots\FeedbackBot\Services\SupportResponseService::class);
        $this->app->singleton(\App\Bots\FeedbackBot\Services\GroupContextService::class);
        $this->app->singleton(\App\Bots\FeedbackBot\Services\MediaMessageService::class);
        $this->app->singleton(\App\Bots\FeedbackBot\Services\CustomerChatSessionService::class);
        $this->app->singleton(\App\Bots\FeedbackBot\Services\ChatStatisticsService::class);
        $this->app->singleton(\App\Bots\FeedbackBot\Services\MessageForwardingService::class);
        $this->app->singleton(\App\Bots\FeedbackBot\Services\AutocloseChatService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        URL::forceScheme('https');
    }
}
