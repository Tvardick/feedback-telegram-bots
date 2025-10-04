<?php

namespace App\Console\Commands;

use App\Models\AuthToken;
use App\Repositories\Contracts\AuthTokenRepositoryInterface;
use App\Enums\TokenStatus;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class DebugAuthToken extends Command
{
    protected $signature = 'debug:auth-token {token?}';
    protected $description = 'Debug AuthToken findValidByToken method';

    public function handle(AuthTokenRepositoryInterface $repo)
    {
        $this->info("=== DEBUGGING findValidByToken METHOD ===");

        // Отримуємо або створюємо валідний токен
        $tokenString = $this->argument('token');
        
        if ($tokenString) {
            $validToken = AuthToken::where('token', $tokenString)->first();
            if (!$validToken) {
                $this->error("Token not found: $tokenString");
                return 1;
            }
        } else {
            $validToken = AuthToken::where('status', TokenStatus::PENDING)
                ->where('expires_at', '>', now())
                ->first();
                
            if (!$validToken) {
                $this->warn("No valid tokens found. Creating test token...");
                $validToken = AuthToken::create([
                    'token' => Str::random(64),
                    'telegram_chat_id' => '999999999',
                    'status' => TokenStatus::PENDING,
                    'expires_at' => now()->addMinutes(10),
                ]);
                $this->info("✅ Test token created!");
            }
        }

        $this->newLine();
        $this->info("=== TOKEN INFO ===");
        $this->line("Token: " . substr($validToken->token, 0, 20) . "...");
        $this->line("Status: " . $validToken->status->value);
        $this->line("Expires: " . $validToken->expires_at);
        $this->line("Chat ID: " . $validToken->telegram_chat_id);

        $this->newLine();
        $this->info("=== TESTING CONDITIONS SEPARATELY ===");

        // Test 1: Basic token lookup
        $basicLookup = AuthToken::where('token', $validToken->token)->first();
        $this->line("1. Basic token lookup: " . ($basicLookup ? "FOUND ✅" : "NOT FOUND ❌"));

        // Test 2: Status condition
        $statusCheck = AuthToken::where('token', $validToken->token)
            ->where('status', TokenStatus::PENDING)
            ->first();
        $this->line("2. Status condition (pending): " . ($statusCheck ? "FOUND ✅" : "NOT FOUND ❌"));

        // Test 3: Expiry condition  
        $expiryCheck = AuthToken::where('token', $validToken->token)
            ->where('status', TokenStatus::PENDING)
            ->where('expires_at', '>', now())
            ->first();
        $this->line("3. Full conditions: " . ($expiryCheck ? "FOUND ✅" : "NOT FOUND ❌"));

        $this->newLine();
        $this->info("=== TESTING REPOSITORY METHOD ===");
        $repositoryResult = $repo->findValidByToken($validToken->token);
        $this->line("Repository result: " . ($repositoryResult ? "FOUND ✅" : "NOT FOUND ❌"));

        if ($repositoryResult) {
            $this->line("Found token ID: " . $repositoryResult->id);
            $this->line("Found token status: " . $repositoryResult->status->value);
            $this->line("Found token expires: " . $repositoryResult->expires_at);
        }

        $this->newLine();
        $this->info("=== DEBUG: ENUM VALUES ===");
        $this->line("TokenStatus::PENDING value: '" . TokenStatus::PENDING->value . "'");
        $this->line("Token status value: '" . $validToken->status->value . "'");
        $this->line("Status comparison: " . (TokenStatus::PENDING === $validToken->status ? "EQUAL ✅" : "NOT EQUAL ❌"));

        // Додатковий тест з raw SQL
        $this->newLine();
        $this->info("=== RAW SQL TEST ===");
        $rawResult = \DB::select("
            SELECT * FROM auth_tokens 
            WHERE token = ? 
            AND status = ? 
            AND expires_at > ?
        ", [$validToken->token, 'pending', now()]);
        
        $this->line("Raw SQL result count: " . count($rawResult));
        
        return 0;
    }
}
