<?php

namespace App\Services;

use App\Models\AuthToken;
use App\Repositories\Contracts\AuthTokenRepositoryInterface;
use Illuminate\Support\Facades\Log;

class TelegramAuthValidator
{
    public function __construct(
        private AuthTokenRepositoryInterface $authRepository,
    ) {}

    public function validateToken(string $token): ?AuthToken
    {
        Log::debug($token);
        $authToken = $this->authRepository->findValidByToken($token);

        if (! $authToken || ! $authToken->isValid()) {
            $cuttedToken = substr($token, 0, 8).'...';
            Log::warning('Invalid auth token: ', ['token' => $cuttedToken]);

            throw new \Exception("Token is missing or Invalid: {$cuttedToken}");
        }

        return $authToken;
    }

    public function validateAuthData(string $login, string $password): array
    {
        [
            'login' => $login,
            'password' => $password,
        ] = $this->sanitizeInput($login, $password);

        $errors = [];

        if (empty($login)) {
            $errors['login'] = 'Login cannot be empty';
        } elseif (strlen($login) < 3 || strlen($login) > 8) {
            $errors['login'] = 'Login must be between 3 and 8 characters';
        }

        if (empty($password)) {
            $errors['password'] = 'Password cannot be empty';
        } elseif (strlen($password) < 4 || strlen($password) > 16) {
            $errors['password'] = 'Password must be between 4 and 16 characters';
        }

        return $errors;
    }

    public function sanitizeInput(string $login, string $password): array
    {
        return [
            'login' => trim($login),
            'password' => trim($password),
        ];
    }
}
