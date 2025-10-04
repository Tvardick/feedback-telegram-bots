<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Log;

class BillingResponseProcessor
{
    public function __construct(
        private readonly BillingDataNormalizeService $normalizeService
    ) {}

    public function decodeResponse(Response $response): array
    {
        return json_decode($response->getBody(), true);
    }

    public function processSimpleResponse(Response $response): array
    {
        $decoded = $this->decodeResponse($response);

        return $this->validateAndProcessResponse($decoded);
    }

    public function processCreditResponse(Response $response): array
    {
        $decoded = $this->decodeResponse($response);
        $validated = $this->validateAndProcessResponse($decoded);

        // If validation failed, return error
        if (isset($validated['error'])) {
            return $validated;
        }

        return $this->normalizeService->checkCreditKeys($validated);
    }

    public function processTariffResponse(Response $response): array
    {
        $decoded = $this->decodeResponse($response);
        $validated = $this->validateAndProcessResponse($decoded);

        // If validation failed, return error
        if (isset($validated['error'])) {
            return $validated;
        }

        $typeOperation = is_array($validated) ? $validated : [$validated];

        return $this->normalizeService->checkTariffKeys($typeOperation);
    }

    public function processTariffDateResponse(Response $response): array
    {
        $decoded = $this->decodeResponse($response);
        $validated = $this->validateAndProcessResponse($decoded);

        // If validation failed, return error
        if (isset($validated['error'])) {
            return $validated;
        }

        $typeOperation = is_array($validated) ? $validated : [$validated];

        return $this->normalizeService->checkTariffDateKeys($typeOperation);
    }

    public function processUserInfoResponse(Response $response): array
    {
        $decoded = $this->decodeResponse($response);
        $validated = $this->validateAndProcessResponse($decoded);

        // If validation failed, return error
        if (isset($validated['error'])) {
            return $validated;
        }

        return $this->normalizeService->checkCustomerInfoKeys($validated);
    }

    /**
     * Validate API response and convert errors to standardized format
     */
    private function validateAndProcessResponse(array $response): array
    {
        // Check if response has the expected structure
        if (! isset($response['code'])) {
            return [
                'error' => true,
                'message' => 'Invalid API response format',
            ];
        }

        // Check if response indicates success
        if ($response['code'] === '200') {
            Log::debug('Raw API response before validation', ['response' => $response]);
            // Success response - msg should contain the actual data
            if (isset($response['msg'])) {
                // Return just the msg content for successful responses
                return is_array($response['msg']) ? $response['msg'] : [];
            }

            return [
                'error' => true,
                'message' => 'Invalid success response format',
            ];
        }

        // Error response - msg should be string with error message
        $errorMessage = isset($response['msg']) && is_string($response['msg'])
            ? $response['msg']
            : 'Unknown API error';

        return [
            'error' => true,
            'message' => $errorMessage,
            'code' => $response['code'],
        ];
    }
}
