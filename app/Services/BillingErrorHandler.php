<?php

namespace App\Services;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;

class BillingErrorHandler
{
    public function handleApiError(\Exception $exception, string $operation, array $context = []): array
    {
        Log::error("Billing API error during {$operation}", [
            'error' => $exception->getMessage(),
            'context' => $context,
            'trace' => $exception->getTraceAsString()
        ]);

        return [
            'error' => true,
            'message' => "Failed to {$operation}",
            'details' => $exception->getMessage()
        ];
    }

    public function handleTimeoutError(string $operation, array $context = []): array
    {
        Log::warning("Billing API timeout during {$operation}", $context);

        return [
            'error' => true,
            'message' => "Timeout during {$operation}",
            'details' => 'Request timed out'
        ];
    }

    public function handleConnectionError(string $operation, array $context = []): array
    {
        Log::error("Billing API connection error during {$operation}", $context);

        return [
            'error' => true,
            'message' => "Connection failed during {$operation}",
            'details' => 'Unable to connect to billing service'
        ];
    }

    public function isSuccessfulResponse(array $response): bool
    {
        return !isset($response['error']) || $response['error'] === false;
    }
}