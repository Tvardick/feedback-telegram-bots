<?php

namespace App\Repositories\Contracts;

use App\Models\AuthToken;

interface AuthTokenRepositoryInterface
{
    /** Creates a new authentication token.
     *
     * @param  $data  array
     */
    public function create(array $data): AuthToken;

    public function findByToken(string $token): ?AuthToken;

    public function findValidByToken(string $token): ?AuthToken;

    public function markAsUsed(AuthToken $authToken): bool;

    public function cleanupExpiredTokens(?int $batchSize = null): int;

    public function generateForChatId(string $chat_id, array $additionalMetadata = []): AuthToken;

    public function invalidateUserTokens(string $chat_id): int;
}
