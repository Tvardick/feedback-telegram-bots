<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

class SetupCommand extends Command
{
    protected $signature = 'app:setup {--force : Overwrite existing .env file}';

    protected $description = 'Interactive setup wizard for configuring the Telegram bot application';

    private array $config = [];

    private array $steps = [
        'welcome',
        'telegram_bots',
        'telegram_groups',
        'logging_groups',
        'admin',
        'database',
        'queue',
        'webhook',
        'billing',
        'review',
        'finalize',
    ];

    private int $currentStep = 0;

    public function handle(): int
    {
        $this->showHeader();

        // Перевірка чи існує .env
        if (File::exists(base_path('.env')) && ! $this->option('force')) {
            if (! $this->confirm('⚠️  .env file already exists. Do you want to reconfigure?', false)) {
                $this->info('Setup cancelled.');

                return Command::SUCCESS;
            }
        }

        // Backup існуючого .env
        $this->backupEnv();

        // Завантажуємо існуючі значення якщо є
        $this->loadExistingEnv();

        // Виконуємо кроки setup
        foreach ($this->steps as $step) {
            $method = 'step'.ucfirst($step);
            if (method_exists($this, $method)) {
                $this->$method();
            }
        }

        return Command::SUCCESS;
    }

    private function showHeader(): void
    {
        $this->newLine();
        $this->line('╔════════════════════════════════════════════════════════════════╗');
        $this->line('║                                                                ║');
        $this->line('║         🤖 Telegram Bot Application Setup Wizard 🤖           ║');
        $this->line('║                                                                ║');
        $this->line('╚════════════════════════════════════════════════════════════════╝');
        $this->newLine();
        $this->info('This wizard will help you configure your Telegram bot application.');
        $this->info('Press Ctrl+C at any time to cancel setup.');
        $this->newLine();
    }

    private function stepWelcome(): void
    {
        $this->showStepHeader('Welcome', 1);

        $this->line('Before we begin, make sure you have:');
        $this->line('  ✓ Created your Telegram bots via @BotFather');
        $this->line('  ✓ Bot tokens from @BotFather');
        $this->line('  ✓ Created Telegram groups for support and logging');
        $this->line('  ✓ Group IDs (get them from @userinfobot)');
        $this->newLine();

        if (! $this->confirm('Ready to continue?', true)) {
            $this->info('Setup cancelled. Run "php artisan app:setup" when ready.');
            exit(0);
        }
    }

    private function stepTelegramBots(): void
    {
        $this->showStepHeader('Telegram Bot Tokens', 2);

        $this->line('Get your bot tokens from @BotFather');
        $this->line('Format: 123456789:ABCdefGHIjklMNOpqrsTUVwxyz');
        $this->newLine();

        // InformerBot
        $informerToken = $this->askWithValidation(
            'InformerBot Token (handles personal cabinet)',
            'INFORMER_TOKEN',
            required: true,
            validator: fn ($value) => $this->validateBotToken($value)
        );
        $this->config['INFORMER_TOKEN'] = $informerToken;

        if ($this->validateBotTokenViaAPI($informerToken)) {
            $this->success('✓ InformerBot token validated successfully');
        }

        // FeedbackBot
        $feedbackToken = $this->askWithValidation(
            'FeedbackBot Token (handles customer support)',
            'FEEDBACK_TOKEN',
            required: true,
            validator: fn ($value) => $this->validateBotToken($value)
        );
        $this->config['FEEDBACK_TOKEN'] = $feedbackToken;

        if ($this->validateBotTokenViaAPI($feedbackToken)) {
            $this->success('✓ FeedbackBot token validated successfully');
        }
    }

    private function stepTelegramGroups(): void
    {
        $this->showStepHeader('Telegram Groups', 3);

        $this->line('Get group IDs by forwarding a message to @userinfobot');
        $this->line('Format: -1001234567890 (negative number for groups)');
        $this->newLine();

        $this->config['FEEDBACK_GROUP'] = $this->askWithValidation(
            'Support Group ID (where FeedbackBot sends customer messages)',
            'FEEDBACK_GROUP',
            required: true,
            validator: fn ($value) => $this->validateGroupId($value)
        );
    }

    private function stepLoggingGroups(): void
    {
        $this->showStepHeader('Logging Groups (Optional)', 4);

        $this->line('Configure Telegram groups for system logs.');
        $this->line('You can skip this and logs will only go to Laravel log files.');
        $this->newLine();

        if (! $this->confirm('Do you want to configure logging groups?', false)) {
            $this->info('Skipped logging groups configuration.');

            return;
        }

        $this->config['LOGGER_INFO_GROUP'] = $this->askWithValidation(
            'Info Logs Group ID',
            'LOGGER_INFO_GROUP',
            required: false,
            validator: fn ($value) => empty($value) || $this->validateGroupId($value)
        );

        $this->config['LOGGER_ERROR_GROUP'] = $this->askWithValidation(
            'Error Logs Group ID',
            'LOGGER_ERROR_GROUP',
            required: false,
            validator: fn ($value) => empty($value) || $this->validateGroupId($value)
        );

        $this->config['LOGGER_INFORMER_GROUP'] = $this->askWithValidation(
            'InformerBot Logs Group ID (leave empty to use INFO group)',
            'LOGGER_INFORMER_GROUP',
            required: false,
            validator: fn ($value) => empty($value) || $this->validateGroupId($value)
        );
    }

    private function stepAdmin(): void
    {
        $this->showStepHeader('Admin Configuration (Optional)', 5);

        $this->line('Your personal Telegram user ID for admin commands.');
        $this->line('Get it from @userinfobot');
        $this->newLine();

        if (! $this->confirm('Do you want to configure admin access?', false)) {
            $this->info('Skipped admin configuration.');

            return;
        }

        $this->config['ADMIN_CHAT_ID'] = $this->askWithValidation(
            'Your Telegram User ID',
            'ADMIN_CHAT_ID',
            required: false,
            validator: fn ($value) => empty($value) || ctype_digit($value)
        );
    }

    private function stepDatabase(): void
    {
        $this->showStepHeader('Database Configuration', 6);

        $useDefaults = $this->confirm('Use default database settings? (MySQL on localhost)', true);

        if ($useDefaults) {
            $this->config['DB_CONNECTION'] = 'mysql';
            $this->config['DB_HOST'] = '127.0.0.1';
            $this->config['DB_PORT'] = '3306';
            $this->config['DB_DATABASE'] = $this->ask('Database name', 'telegram_bots');
            $this->config['DB_USERNAME'] = $this->ask('Database username', 'root');
            $this->config['DB_PASSWORD'] = $this->secret('Database password (leave empty for none)') ?? '';
        } else {
            $this->config['DB_CONNECTION'] = $this->choice('Database type', ['mysql', 'pgsql', 'sqlite'], 'mysql');
            $this->config['DB_HOST'] = $this->ask('Database host', '127.0.0.1');
            $this->config['DB_PORT'] = $this->ask('Database port', $this->config['DB_CONNECTION'] === 'pgsql' ? '5432' : '3306');
            $this->config['DB_DATABASE'] = $this->ask('Database name', 'telegram_bots');
            $this->config['DB_USERNAME'] = $this->ask('Database username', 'root');
            $this->config['DB_PASSWORD'] = $this->secret('Database password') ?? '';
        }

        // Тестуємо підключення
        if ($this->confirm('Test database connection now?', true)) {
            $this->testDatabaseConnection();
        }
    }

    private function stepQueue(): void
    {
        $this->showStepHeader('Queue Configuration', 7);

        $this->line('Queue driver handles background jobs.');
        $this->line('  • sync - No queue (jobs run immediately, good for local dev)');
        $this->line('  • redis - Recommended for production');
        $this->line('  • database - Good alternative to Redis');
        $this->newLine();

        $queueDriver = $this->choice(
            'Select queue driver',
            ['sync', 'redis', 'database'],
            'sync'
        );

        $this->config['QUEUE_CONNECTION'] = $queueDriver;

        if ($queueDriver === 'redis') {
            $this->config['REDIS_HOST'] = $this->ask('Redis host', '127.0.0.1');
            $this->config['REDIS_PORT'] = $this->ask('Redis port', '6379');
            $this->config['REDIS_PASSWORD'] = $this->secret('Redis password (leave empty for none)') ?? 'null';
        }
    }

    private function stepWebhook(): void
    {
        $this->showStepHeader('Webhook URLs (Optional)', 8);

        $this->line('Webhook URLs are required for production.');
        $this->line('For local development, you can skip this.');
        $this->newLine();

        if (! $this->confirm('Configure webhook URLs now?', false)) {
            $this->info('Skipped webhook configuration.');
            $this->config['FEEDBACK_URL'] = '';
            $this->config['INFORMER_URL'] = '';

            return;
        }

        $domain = $this->ask('Your domain (e.g., example.com)');

        $this->config['FEEDBACK_URL'] = $this->ask(
            'FeedbackBot webhook URL',
            "https://{$domain}/api/telegram/feedback"
        );

        $this->config['INFORMER_URL'] = $this->ask(
            'InformerBot webhook URL',
            "https://{$domain}/api/telegram/informer"
        );

        $this->config['APP_URL'] = "https://{$domain}";
    }

    private function stepBilling(): void
    {
        $this->showStepHeader('Billing API (Optional)', 9);

        $this->line('External billing system integration.');
        $this->newLine();

        if (! $this->confirm('Configure billing API?', false)) {
            $this->info('Skipped billing API configuration.');
            $this->config['BILLING_API_HOST'] = 'https://my.dominet.com.ua/api.php';

            return;
        }

        $this->config['BILLING_API_HOST'] = $this->ask(
            'Billing API URL',
            'https://my.dominet.com.ua/api.php'
        );

        $this->config['BILLING_API_TIMEOUT'] = $this->ask('API timeout (seconds)', '3');
    }

    private function stepReview(): void
    {
        $this->showStepHeader('Review Configuration', 10);

        $this->line('Please review your configuration:');
        $this->newLine();

        // Critical settings
        $this->line('<fg=yellow>🤖 Telegram Bots:</>');
        $this->line("  INFORMER_TOKEN: {$this->maskToken($this->config['INFORMER_TOKEN'] ?? '')}");
        $this->line("  FEEDBACK_TOKEN: {$this->maskToken($this->config['FEEDBACK_TOKEN'] ?? '')}");
        $this->newLine();

        $this->line('<fg=yellow>👥 Groups:</>');
        $this->line("  FEEDBACK_GROUP: {$this->config['FEEDBACK_GROUP'] ?? 'not set'}");
        if (! empty($this->config['LOGGER_INFO_GROUP'])) {
            $this->line("  LOGGER_INFO_GROUP: {$this->config['LOGGER_INFO_GROUP']}");
        }
        if (! empty($this->config['LOGGER_ERROR_GROUP'])) {
            $this->line("  LOGGER_ERROR_GROUP: {$this->config['LOGGER_ERROR_GROUP']}");
        }
        $this->newLine();

        $this->line('<fg=yellow>💾 Database:</>');
        $this->line("  Connection: {$this->config['DB_CONNECTION'] ?? 'mysql'}");
        $this->line("  Database: {$this->config['DB_DATABASE'] ?? 'telegram_bots'}");
        $this->newLine();

        $this->line('<fg=yellow>⚙️  Queue:</>');
        $this->line("  Driver: {$this->config['QUEUE_CONNECTION'] ?? 'sync'}");
        $this->newLine();

        if (! $this->confirm('Is this configuration correct?', true)) {
            $this->error('Setup cancelled. Please run "php artisan app:setup" again.');
            exit(0);
        }
    }

    private function stepFinalize(): void
    {
        $this->showStepHeader('Finalizing Setup', 11);

        // Створюємо .env файл
        $this->info('Creating .env file...');
        $this->createEnvFile();
        $this->success('✓ .env file created');

        // Генеруємо APP_KEY
        $this->info('Generating application key...');
        $this->call('key:generate', ['--force' => true]);
        $this->success('✓ Application key generated');

        $this->newLine(2);
        $this->line('╔════════════════════════════════════════════════════════════════╗');
        $this->line('║                    🎉 Setup Complete! 🎉                      ║');
        $this->line('╚════════════════════════════════════════════════════════════════╝');
        $this->newLine();

        $this->line('Next steps:');
        $this->line('  1. Run migrations:        php artisan migrate');
        $this->line('  2. Fill button data:      php artisan app:fill-database');
        $this->line('  3. Set up webhooks:       php artisan telegram:set-webhook');
        $this->line('  4. Start application:     php artisan serve');
        $this->newLine();

        if ($this->config['QUEUE_CONNECTION'] === 'redis') {
            $this->warn('⚠️  Don\'t forget to start queue worker:');
            $this->line('  php artisan queue:work --daemon');
            $this->newLine();
        }

        $this->info('Configuration saved to .env file.');
        $this->info('Backup of previous .env saved to .env.backup (if existed).');
    }

    private function showStepHeader(string $title, int $step): void
    {
        $total = count($this->steps);
        $this->newLine();
        $this->line("────────────────────────────────────────────────────────────────");
        $this->line("<fg=cyan>Step {$step}/{$total}: {$title}</>");
        $this->line("────────────────────────────────────────────────────────────────");
        $this->newLine();
    }

    private function askWithValidation(
        string $question,
        string $key,
        bool $required = false,
        ?callable $validator = null,
        ?string $default = null
    ): string {
        $existingValue = $this->config[$key] ?? null;

        if ($existingValue) {
            $question .= " <fg=gray>[current: {$this->maskToken($existingValue)}]</>";
        } elseif ($default) {
            $question .= " <fg=gray>[default: {$default}]</>";
        }

        while (true) {
            $value = $this->ask($question, $existingValue ?? $default ?? '');

            if (empty($value) && ! $required) {
                return '';
            }

            if (empty($value) && $required) {
                $this->error('This field is required.');

                continue;
            }

            if ($validator && ! $validator($value)) {
                continue;
            }

            return $value;
        }
    }

    private function validateBotToken(string $token): bool
    {
        if (! preg_match('/^\d+:[A-Za-z0-9_-]{35}$/', $token)) {
            $this->error('Invalid token format. Expected format: 123456789:ABCdefGHIjklMNOpqrsTUVwxyz');

            return false;
        }

        return true;
    }

    private function validateBotTokenViaAPI(string $token): bool
    {
        try {
            $response = Http::timeout(5)->get("https://api.telegram.org/bot{$token}/getMe");

            if ($response->successful() && $response->json('ok')) {
                $botInfo = $response->json('result');
                $this->line("  Bot: @{$botInfo['username']} ({$botInfo['first_name']})");

                return true;
            }

            $this->warn('⚠️  Could not validate token via Telegram API');

            return true; // Продовжуємо навіть якщо API недоступний
        } catch (\Exception $e) {
            $this->warn('⚠️  Could not validate token: '.$e->getMessage());

            return true;
        }
    }

    private function validateGroupId(string $id): bool
    {
        if (! preg_match('/^-?\d+$/', $id)) {
            $this->error('Invalid group ID format. Expected format: -1001234567890');

            return false;
        }

        return true;
    }

    private function testDatabaseConnection(): void
    {
        try {
            config([
                'database.connections.test' => [
                    'driver' => $this->config['DB_CONNECTION'],
                    'host' => $this->config['DB_HOST'],
                    'port' => $this->config['DB_PORT'],
                    'database' => $this->config['DB_DATABASE'],
                    'username' => $this->config['DB_USERNAME'],
                    'password' => $this->config['DB_PASSWORD'],
                ],
            ]);

            \DB::connection('test')->getPdo();
            $this->success('✓ Database connection successful');
        } catch (\Exception $e) {
            $this->error('✗ Database connection failed: '.$e->getMessage());
            if (! $this->confirm('Continue anyway?', false)) {
                exit(0);
            }
        }
    }

    private function backupEnv(): void
    {
        if (File::exists(base_path('.env'))) {
            File::copy(base_path('.env'), base_path('.env.backup'));
            $this->info('✓ Existing .env backed up to .env.backup');
        }
    }

    private function loadExistingEnv(): void
    {
        if (File::exists(base_path('.env'))) {
            $envContent = File::get(base_path('.env'));
            preg_match_all('/^([A-Z_]+)=(.*)$/m', $envContent, $matches, PREG_SET_ORDER);

            foreach ($matches as $match) {
                $this->config[$match[1]] = trim($match[2], '"\'');
            }
        }
    }

    private function createEnvFile(): void
    {
        $template = File::get(base_path('.env.example'));

        foreach ($this->config as $key => $value) {
            // Escape special characters in value
            $escapedValue = $this->escapeEnvValue($value);

            // Replace in template
            $template = preg_replace(
                "/^{$key}=.*$/m",
                "{$key}={$escapedValue}",
                $template
            );
        }

        File::put(base_path('.env'), $template);
        File::chmod(base_path('.env'), 0600);
    }

    private function escapeEnvValue(string $value): string
    {
        // Якщо містить пробіли або спецсимволи - загортаємо в лапки
        if (preg_match('/[\s#]/', $value)) {
            return '"'.str_replace('"', '\\"', $value).'"';
        }

        return $value;
    }

    private function maskToken(string $token): string
    {
        if (strlen($token) < 10) {
            return $token;
        }

        return substr($token, 0, 10).'...'.substr($token, -4);
    }

    private function success(string $message): void
    {
        $this->line("<fg=green>{$message}</>");
    }
}
