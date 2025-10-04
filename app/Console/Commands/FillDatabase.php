<?php

namespace App\Console\Commands;

use App\Enums\BotType;
use App\Models\Button;
use App\Models\DescriptionButton;
use Illuminate\Console\Command;

class FillDatabase extends Command
{
    use \App\Traits\DataPrepare;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:fill-database {--bot= : Specific bot type (informer/feedback)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fill 2 tables in Database buttons and description_buttons from json files';

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        try {
            $specific_bot = $this->option('bot');

            if ($specific_bot) {
                $botType = BotType::tryFrom($specific_bot);
                if (! $botType) {
                    $this->error("Invalid bot type specified: {$specific_bot}, available types are: informer, feedback");

                    return;
                }
                $this->fillForBot($botType);
            } else {
                $this->fillForBot(BotType::INFORMER);
                $this->fillForBot(BotType::FEEDBACK);
            }
            $this->info('✅ Database filled successfully!');
        } catch (\Exception $e) {
            $this->error("❌ Error: {$e->getMessage()}");
        }
    }

    private function fillForBot(BotType $botType): void
    {
        $this->info("Filling database for bot: {$botType->value}");

        $this->fillButtons($botType);
        $this->fillDescriptions($botType);
    }

    private function fillButtons(BotType $botType): void
    {
        $buttons = $this->getButtonForBot($botType);
        if (empty($buttons)) {
            $this->error("No buttons found for bot type: {$botType->value}");

            return;
        }
        foreach ($buttons as $buttonName => $buttonData) {
            if (! $this->validateButtonStructure($buttonName, $buttonData)) {
                continue;
            }

            $data = [
                'name' => $buttonName,
                'bot_type' => $botType->value,
                'buttons' => $buttonData['buttons'],
                'columns' => $buttonData['columns'] ?? 1,
                'active' => true,
            ];
            $button = Button::updateOrCreate(
                ['name' => $buttonName, 'bot_type' => $botType->value],
                $data
            );

            if ($button->wasRecentlyCreated) {
                $this->line("Button '{$buttonName}' created successfully.");
            } else {
                $this->line("Button '{$buttonName}' updated successfully.");
            }
        }
    }

    private function fillDescriptions(BotType $botType): void
    {
        $descriptions = $this->getDescriptionForBot($botType);
        if (empty($descriptions)) {
            $this->error("No descriptions found for bot type: {$botType->value}");

            return;
        }
        foreach ($descriptions as $name => $text) {
            $data = [
                'name' => $name,
                'bot_type' => $botType,
                'description' => $text,
                'active' => true,
            ];
            $description = DescriptionButton::updateOrCreate(
                ['name' => $name, 'bot_type' => $botType->value],
                $data
            );
            if ($description->wasRecentlyCreated) {
                $this->line("Description '{$name}' created successfully.");
            } else {
                $this->line("Description '{$name}' updated successfully.");
            }
        }
    }

    protected function validateButtonStructure(string $buttonName, array $buttonData): bool
    {
        if (! isset($buttonData['buttons']) || ! is_array($buttonData['buttons'])) {
            $this->error("Invalid structure for button: {$buttonName}");

            return false;
        }
        foreach ($buttonData['buttons'] as $index => $button) {
            if (! isset($button['text'])) {
                $this->error("Button '{$buttonName}' item {$index} missing 'text' field");

                return false;
            }

            if (! isset($button['callback_data']) && ! isset($button['url']) && ! isset($button['web_app'])) {
                $this->error("Button '{$buttonName}' item {$index} missing action");
            }
            if (! is_string($button['text'])) {
                $this->error("  ❌ Button '{$buttonName}' item {$index} 'text' must be string");

                return false;
            }

            if (isset($button['callback_data']) && ! is_string($button['callback_data'])) {
                $this->error("  ❌ Button '{$buttonName}' item {$index} 'callback_data' must be string");

                return false;
            }

            if (isset($button['url']) && ! is_string($button['url'])) {
                $this->error("  ❌ Button '{$buttonName}' item {$index} 'url' must be string");

                return false;
            }

            if (isset($button['web_app'])) {
                if (! is_array($button['web_app']) || ! isset($button['web_app']['url'])) {
                    $this->error("  ❌ Button '{$buttonName}' item {$index} 'web_app' must have 'url' field");

                    return false;
                }
                if (! is_string($button['web_app']['url'])) {
                    $this->error("  ❌ Button '{$buttonName}' item {$index} 'web_app.url' must be string");

                    return false;
                }
            }
        }

        return true;
    }
}
