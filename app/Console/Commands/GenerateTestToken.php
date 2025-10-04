<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GenerateTestToken extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'telegram:test-token {chat_id=123456789} {--minutes=10}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate test token for Telegram authentication';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $chatId = $this->argument('chat_id');
        $minutes = $this->option('minutes');

        // Generate token
        $token = Str::random(64);

        // Clear old tokens for this chat_id
        DB::table('auth_tokens')
            ->where('telegram_chat_id', $chatId)
            ->delete();

        // Create new token
        DB::table('auth_tokens')->insert([
            'token' => $token,
            'telegram_chat_id' => $chatId,
            'status' => 'pending',
            'expires_at' => now()->addMinutes((int) $minutes),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $url = url("/telegram-auth?token={$token}");

        $this->info('✅ Test token generated successfully!');
        $this->line("📱 Chat ID: {$chatId}");
        $this->line("⏰ Expires in: {$minutes} minutes");
        $this->line("🔗 URL: {$url}");
        $this->line('');
        $this->comment('You can now test the authentication at the URL above.');

        return 0;
    }
}
