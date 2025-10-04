<?php

namespace App\Repositories;

use App\Enums\TokenStatus;
use App\Models\AuthToken;
use App\Repositories\Contracts\AuthTokenRepositoryInterface;
use Carbon\Carbon;

class AuthTokenRepository implements AuthTokenRepositoryInterface
{
    public function create(array $data): AuthToken
    {
        return AuthToken::create($data);
    }

    public function findByToken(string $token): ?AuthToken
    {
        return AuthToken::where('token', $token)->first();
    }

    public function findValidByToken(string $token): ?AuthToken
    {
        return AuthToken::where('token', $token)
            ->where('status', TokenStatus::PENDING)
            ->where('expires_at', '>', Carbon::now())

            ->first();
    }

    public function markAsUsed(AuthToken $token): bool
    {
        return $token->update(['status' => TokenStatus::USED]);
    }

    public function cleanupExpiredTokens(?int $batchSize = null): int
    {
        $query = AuthToken::where('expires_at', '<', Carbon::now())
            ->orWhere('status', TokenStatus::USED);

        if ($batchSize) {
            $query->limit($batchSize);
        }

        return $query->delete();
    }

    public function generateForChatId(string $chatId, array $additionalMetadata = []): AuthToken
    {
        $metadata = [
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ];

        // Merge additional metadata
        $metadata = array_merge($metadata, $additionalMetadata);

        return $this->create([
            'token' => bin2hex(random_bytes(32)),
            'telegram_chat_id' => $chatId,
            'status' => TokenStatus::PENDING,
            'expires_at' => Carbon::now()->addMinutes(10),
            'metadata' => $metadata,
        ]);
    }

    public function invalidateUserTokens(string $chat_id): int
    {
        return AuthToken::where('telegram_chat_id', $chat_id)
            ->where('status', TokenStatus::PENDING)
            ->update(['status' => TokenStatus::USED]);
    }
}
