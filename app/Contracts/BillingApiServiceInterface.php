<?php

namespace App\Contracts;

interface BillingApiServiceInterface
{
    public function authUser(string $chat_id, string $authData): array;

    public function getBalance(string $chat_id): array;

    public function logOut(string $chat_id): array;

    public function checkAuth(string $chat_id): array;

    public function checkCredit(string $chat_id): array;

    public function getCredit(string $chat_id): array;

    public function getUserInfo(string $chat_id): array;

    public function getTariff(string $chat_id): array;

    public function getTariffDate(string $chat_id): array;
}
