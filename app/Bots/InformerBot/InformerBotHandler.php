<?php

namespace App\Bots\InformerBot;

use App\Contracts\TelegramActionInterface;
use App\Exceptions\AppLevelException;
use App\Exceptions\UserLevelException;
use App\Factories\Telegram\TelegramUpdateDTOFactory;
use App\Http\Requests\TelegramInformerRequest;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\TelegramBotService;
use App\Services\TelegramValidationService;
use Illuminate\Support\Facades\Log;

class InformerBotHandler
{
    /**
     * @param  TelegramActionInterface[]  $actions
     */
    public function __construct(
        private TelegramBotService $botService,
        private UserRepositoryInterface $userRepository,
        private TelegramUpdateDTOFactory $updateDTOFactory,
        private TelegramValidationService $validationService,
        private readonly array $actions,
    ) {}

    public function handle(TelegramInformerRequest $request): void
    {
        $dto = null;
        try {
            $dto = $this->updateDTOFactory->createFromRequest($request);
            Log::info('Received Telegram update', ['update' => $dto]);

            $user = $this->userRepository->findOrCreateByTelegramId($dto->from->id, $dto->from);

            Log::info('Action is: ', ['data' => $this->actions]);
            foreach ($this->actions as $action) {
                assert($action instanceof TelegramActionInterface, 'Action must implement TelegramActionInterface');
                if ($action->canHandle($dto)) {
                    $action->handle($dto, $user);

                    return;
                }
            }
        } catch (AppLevelException|UserLevelException $e) {
            Log::error('Error processing Telegram update', [
                'error' => $e->getMessage(),
                'update' => $request->all(),
            ]);

            // Only send message if we have DTO with chat ID
            if ($dto && isset($dto->from->id)) {
                $this->botService->informerBot()->sendMessage([
                    'chat_id' => $dto->from->id,
                    'text' => $e->getMessage(),
                ]);
            }
        }
    }
}
