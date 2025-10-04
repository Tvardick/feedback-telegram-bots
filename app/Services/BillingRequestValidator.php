<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class BillingRequestValidator
{
    /**
     * Validate chat ID format
     */
    public function validateChatId(string $chatId): void
    {
        if (empty($chatId)) {
            throw new ValidationException('Chat ID cannot be empty');
        }

        if (! is_numeric($chatId)) {
            throw new ValidationException('Chat ID must be numeric');
        }

        if (strlen($chatId) > 20) {
            throw new ValidationException('Chat ID is too long');
        }

        if ((int) $chatId <= 0) {
            throw new ValidationException('Chat ID must be positive');
        }
    }

    /**
     * Validate authentication request
     */
    public function validateAuthRequest(string $chatId, string $authData): void
    {
        $this->validateChatId($chatId);

        if (empty($authData)) {
            throw new ValidationException('Authentication data cannot be empty');
        }

        if (strlen($authData) < 3) {
            throw new ValidationException('Authentication data is too short');
        }

        if (strlen($authData) > 1000) {
            throw new ValidationException('Authentication data is too long');
        }

        // Check for potentially malicious patterns
        $maliciousPatterns = [
            '/\<script\>/i',
            '/javascript:/i',
            '/onload=/i',
            '/onerror=/i',
            '/\<iframe/i',
        ];

        foreach ($maliciousPatterns as $pattern) {
            if (preg_match($pattern, $authData)) {
                throw new ValidationException('Authentication data contains invalid characters');
            }
        }
    }

    /**
     * Validate API response structure
     *
     * @param  $response  array
     */
    public function validateApiResponse(array $response, string $operation): void
    {
        // Check if response has required structure
        if (isset($response['error']) && $response['error'] === true) {
            if (! isset($response['message'])) {
                throw new ValidationException("Invalid error response structure for {$operation}");
            }
        }

        // Validate specific response types
        switch ($operation) {
            case 'balance':
                $this->validateBalanceResponse($response);
                break;
            case 'user_info':
                $this->validateUserInfoResponse($response);
                break;
            case 'tariff':
                $this->validateTariffResponse($response);
                break;
            case 'credit':
                $this->validateCreditResponse($response);
                break;
        }
    }

    /**
     * Validate balance response
     *
     * @param  $response  array
     */
    private function validateBalanceResponse(array $response): void
    {
        if (isset($response['error']) && $response['error'] === true) {
            return; // Error responses don't need data validation
        }

        // Balance should be numeric if present
        if (isset($response['balance']) && ! is_numeric($response['balance'])) {
            throw new ValidationException('Invalid balance format in response');
        }
    }

    /**
     * Validate user info response
     *
     * @param  $response  array
     */
    private function validateUserInfoResponse(array $response): void
    {
        if (isset($response['error']) && $response['error'] === true) {
            return; // Error responses don't need data validation
        }

        $requiredFields = ['dogovor', 'fio', 'addr'];

        foreach ($requiredFields as $field) {
            if (isset($response[$field]) && ! is_string($response[$field])) {
                throw new ValidationException("Invalid {$field} format in user info response");
            }
        }
    }

    /**
     * Validate tariff response
     *
     * @param  $response  array
     */
    private function validateTariffResponse(array $response): void
    {
        if (isset($response['error']) && $response['error'] === true) {
            return; // Error responses don't need data validation
        }

        if (isset($response['tariff_name']) && ! is_string($response['tariff_name'])) {
            throw new ValidationException('Invalid tariff_name format in response');
        }

        if (isset($response['tariff_value']) && ! is_numeric($response['tariff_value'])) {
            throw new ValidationException('Invalid tariff_value format in response');
        }
    }

    /**
     * Validate credit response
     *
     * @param  $response  array
     */
    private function validateCreditResponse(array $response): void
    {
        if (isset($response['error']) && $response['error'] === true) {
            return; // Error responses don't need data validation
        }

        if (isset($response['credit_set']) && ! is_numeric($response['credit_set'])) {
            throw new ValidationException('Invalid credit_set format in response');
        }

        if (isset($response['days']) && ! is_numeric($response['days'])) {
            throw new ValidationException('Invalid days format in response');
        }
    }

    /**
     * Sanitize input data
     */
    public function sanitizeInput(string $input): string
    {
        // Remove any control characters
        $input = preg_replace('/[\x00-\x1F\x7F]/', '', $input);

        // Trim whitespace
        $input = trim($input);

        // Remove multiple spaces
        $input = preg_replace('/\s+/', ' ', $input);

        return $input;
    }

    /**
     * Check if chat ID is in valid format for Telegram
     */
    public function isTelegramChatId(string $chatId): bool
    {
        // Telegram chat IDs can be positive (user) or negative (group/channel)
        return is_numeric($chatId) && $chatId !== '0';
    }
}
