<?php

namespace App\Providers;

use App\Bots\InformerBot\Actions\CallBackAction;
use App\Bots\InformerBot\Actions\CommandsAction;
use App\Bots\InformerBot\InformerBotHandler;
use App\Factories\Telegram\TelegramUpdateDTOFactory;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\TelegramBotService;
use App\Services\TelegramValidationService;
use Illuminate\Support\ServiceProvider;

class InformerHandlerServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->registerActions();
        $this->registerHandlers();
    }

    private function registerActions(): void
    {
        $this->app->bind(CommandsAction::class);
        $this->app->bind(CallBackAction::class);

        $this->app->tag([
            CommandsAction::class,
            CallBackAction::class,
        ], 'telegram.informer.actions');
    }

    private function registerHandlers(): void
    {
        $this->app->bind(InformerBotHandler::class, function ($app) {
            $actions = iterator_to_array($app->tagged('telegram.informer.actions'));

            return new InformerBotHandler(
                $app->make(TelegramBotService::class),
                $app->make(UserRepositoryInterface::class),
                $app->make(TelegramUpdateDTOFactory::class),
                $app->make(TelegramValidationService::class),
                $actions
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
