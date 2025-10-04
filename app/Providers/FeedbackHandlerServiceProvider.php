<?php

namespace App\Providers;

use App\Bots\FeedbackBot\Actions\CallBackAction;
use App\Bots\FeedbackBot\Actions\ChatMemberAction;
use App\Bots\FeedbackBot\Actions\ChattingAction;
use App\Bots\FeedbackBot\Actions\CommandsAction;
use App\Bots\FeedbackBot\Actions\EditedMessageAction;
use App\Bots\FeedbackBot\Actions\GroupSupportAction;
use App\Bots\FeedbackBot\Services\AutocloseChatService;
use App\Bots\FeedbackBot\Services\FeedbackLogService;
use App\Bots\FeedbackBot\TelegramFeedbackHandler;
use App\Factories\Telegram\TelegramUpdateDTOFactory;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\TelegramBotService;
use App\Services\TelegramValidationService;
use Illuminate\Support\ServiceProvider;

class FeedbackHandlerServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->registerActions();
        $this->registerHandlers();
        $this->registerServices();
    }

    private function registerActions(): void
    {
        $this->app->bind(CommandsAction::class);
        $this->app->bind(CallBackAction::class);
        $this->app->bind(ChatMemberAction::class);
        $this->app->bind(ChattingAction::class);
        $this->app->bind(EditedMessageAction::class);
        $this->app->bind(GroupSupportAction::class);

        $this->app->tag([
            CommandsAction::class,
            CallBackAction::class,
            ChatMemberAction::class,
            ChattingAction::class,
            EditedMessageAction::class,
            GroupSupportAction::class,
        ], 'telegram.feedback.actions');
    }

    private function registerServices(): void
    {
        $this->app->singleton(TelegramBotService::class);
        $this->app->singleton(TelegramUpdateDTOFactory::class);
        $this->app->singleton(TelegramValidationService::class);
        $this->app->singleton(FeedbackLogService::class);
    }

    private function registerHandlers(): void
    {
        $this->app->bind(TelegramFeedbackHandler::class, function ($app) {
            return new TelegramFeedbackHandler(
                $app->make(TelegramBotService::class),
                $app->make(UserRepositoryInterface::class),
                $app->make(TelegramUpdateDTOFactory::class),
                $app->make(FeedbackLogService::class),
                $app->make(TelegramValidationService::class),
                $app->make(AutocloseChatService::class),
                [
                    $app->make(CommandsAction::class),
                    $app->make(CallBackAction::class),
                    $app->make(ChatMemberAction::class),
                    $app->make(ChattingAction::class),
                    $app->make(EditedMessageAction::class),
                    $app->make(GroupSupportAction::class),
                ]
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
