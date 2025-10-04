<?php

namespace App\Services;

class BillingParameterBuilder
{
    public function buildAuthParams(string $chat_id, string $authData): array
    {
        return [
            'type' => 'auth',
            'logpass' => $authData,
            'chat_id' => $chat_id,
        ];
    }

    public function buildBalanceParams(string $chat_id): array
    {
        return [
            'type' => 'get_balance',
            'chat_id' => $chat_id
        ];
    }

    public function buildLogoutParams(string $chat_id): array
    {
        return [
            'type' => 'logout',
            'chat_id' => $chat_id
        ];
    }

    public function buildCheckAuthParams(string $chat_id): array
    {
        return [
            'type' => 'check_auth',
            'chat_id' => $chat_id
        ];
    }

    public function buildCheckCreditParams(string $chat_id): array
    {
        return [
            'type' => 'check_get_credit',
            'chat_id' => $chat_id
        ];
    }

    public function buildGetCreditParams(string $chat_id): array
    {
        return [
            'type' => 'get_credit',
            'chat_id' => $chat_id
        ];
    }

    public function buildGetTariffParams(string $chat_id): array
    {
        return [
            'type' => 'get_tariff',
            'chat_id' => $chat_id
        ];
    }

    public function buildGetTariffDateParams(string $chat_id): array
    {
        return [
            'type' => 'get_tariff_date',
            'chat_id' => $chat_id
        ];
    }

    public function buildGetUserInfoParams(string $chat_id): array
    {
        return [
            'type' => 'get_user_info',
            'chat_id' => $chat_id
        ];
    }
}