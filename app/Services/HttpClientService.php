<?php

namespace App\Services;

use App\Contracts\HttpClientInterface;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class HttpClientService implements HttpClientInterface
{
    public function __construct(
        private readonly BillingConfigService $configService
    ) {}

    public function post(string $url, array $data): Response
    {
        return Http::connectTimeout($this->configService->getApiTimeout())
            ->asForm()
            ->post($url, $data);
    }
}