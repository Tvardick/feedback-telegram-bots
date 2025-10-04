<?php

namespace App\Services;

class BillingConfigService
{
    public function getApiHost(): string
    {
        return config('api.billing_api.host');
    }

    public function getApiTimeout(): int
    {
        return config('api.billing_api.timeout', 3);
    }
}
