<?php

namespace App\Services;

class BillingDataNormalizeService
{
    private array $tariffKeys = ['tariff_name', 'tariff_value'];

    private array $tariffDateKeys = ['tariff_date'];

    private array $creditKeys = ['credit_set', 'days'];

    private array $customerInfoKeys = [
        'dogovor',
        'fio',
        'addr',
        'tariff_name',
        'tariff_value',
        'access',
    ];

    public function checkTariffKeys(array $response): array
    {
        $result = [];
        foreach ($this->tariffKeys as $key) {
            if (! array_key_exists($key, $response)) {
                $result[$key] = 'null';
            } else {
                $result[$key] = $response[$key];
            }
        }

        return $result;
    }

    public function checkTariffDateKeys(array $response): array
    {
        $result = [];
        foreach ($this->tariffDateKeys as $key) {
            if (! array_key_exists($key, $response)) {
                $result[$key] = 'null';
            } else {
                $result[$key] = $response[$key];
            }
        }

        return $result;
    }

    public function checkCreditKeys(array $response): array
    {
        $result = [];
        foreach ($this->creditKeys as $key) {
            if (! array_key_exists($key, $response)) {
                $result[$key] = 'null';
            } else {
                $result[$key] = $response[$key];
            }
        }

        return $result;
    }

    public function checkCustomerInfoKeys(array $response): array
    {
        $result = [];
        foreach ($this->customerInfoKeys as $key) {
            if (! array_key_exists($key, $response)) {
                $result[$key] = 'null';
            } else {
                $result[$key] = $response[$key];
            }
        }

        return $result;
    }
}
