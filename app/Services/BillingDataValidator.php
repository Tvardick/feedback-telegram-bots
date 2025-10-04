<?php

namespace App\Services;

class BillingDataValidator
{
    /**
     * Validate billing data before caching
     */
    public function validateForCaching(array $data): bool
    {
        return $this->isValidData($data);
    }

    /**
     * Check if data is valid and doesn't contain null strings
     */
    private function isValidData(array $data): bool
    {
        if (empty($data)) {
            return false;
        }

        return !$this->containsNullStrings($data);
    }

    /**
     * Recursively check if array contains 'null' string values
     */
    private function containsNullStrings(array $data): bool
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                if ($this->containsNullStrings($value)) {
                    return true;
                }
            } elseif (is_string($value) && strtolower($value) === 'null') {
                return true;
            } elseif ($key === 'null' || (is_string($key) && strtolower($key) === 'null')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Clean data by removing null string values
     */
    public function cleanData(array $data): array
    {
        $cleaned = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && strtolower($key) === 'null') {
                continue;
            }

            if (is_array($value)) {
                $cleanedValue = $this->cleanData($value);
                if (!empty($cleanedValue)) {
                    $cleaned[$key] = $cleanedValue;
                }
            } elseif (is_string($value) && strtolower($value) === 'null') {
                continue;
            } else {
                $cleaned[$key] = $value;
            }
        }

        return $cleaned;
    }

    /**
     * Validate and clean data for caching
     */
    public function validateAndClean(array $data): ?array
    {
        if (empty($data)) {
            return null;
        }

        $cleanedData = $this->cleanData($data);
        
        if (empty($cleanedData)) {
            return null;
        }

        if ($this->validateForCaching($cleanedData)) {
            return $cleanedData;
        }

        return null;
    }

    /**
     * Check if specific field contains null string
     */
    public function hasNullField(array $data, string $field): bool
    {
        if (!isset($data[$field])) {
            return false;
        }

        $value = $data[$field];
        
        if (is_string($value) && strtolower($value) === 'null') {
            return true;
        }

        if (is_array($value) && $this->containsNullStrings($value)) {
            return true;
        }

        return false;
    }
}