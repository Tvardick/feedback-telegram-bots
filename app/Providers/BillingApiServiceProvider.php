<?php

namespace App\Providers;

use App\Contracts\BillingApiServiceInterface;
use App\Services\BillingApiService;
use Illuminate\Support\ServiceProvider;

class BillingApiServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(BillingApiServiceInterface::class, BillingApiService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
