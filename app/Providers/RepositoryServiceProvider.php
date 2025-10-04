<?php

namespace App\Providers;

use App\Repositories\AuthTokenRepository;
use App\Repositories\ChatHistoryRepository;
use App\Repositories\Contracts\AuthTokenRepositoryInterface;
use App\Repositories\Contracts\ChatHistoryRepositoryInterface;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Repositories\Contracts\GroupStateRepositoryInterface;
use App\Repositories\Contracts\PaymentReminderRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\GroupRepository;
use App\Repositories\GroupStateRepository;
use App\Repositories\PaymentReminderRepository;
use App\Repositories\UserRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(UserRepositoryInterface::class, UserRepository::class);
        $this->app->bind(ChatHistoryRepositoryInterface::class, ChatHistoryRepository::class);
        $this->app->bind(GroupRepositoryInterface::class, GroupRepository::class);
        $this->app->bind(GroupStateRepositoryInterface::class, GroupStateRepository::class);
        $this->app->bind(AuthTokenRepositoryInterface::class, AuthTokenRepository::class);
        $this->app->bind(PaymentReminderRepositoryInterface::class, PaymentReminderRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
