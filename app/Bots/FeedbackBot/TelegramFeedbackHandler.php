<?php

namespace App\Bots\FeedbackBot;

use App\Contracts\TelegramActionInterface;
use App\Bots\FeedbackBot\Services\AutocloseChatService;
use App\Bots\FeedbackBot\Services\FeedbackLogService;
use App\DTO\Telegram\TelegramUpdateDTO;
use App\Exceptions\AppLevelException;
use App\Exceptions\UserLevelException;
use App\Factories\Telegram\TelegramUpdateDTOFactory;
use App\Http\Requests\TelegramFeedbackRequest;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\TelegramBotService;
use App\Services\TelegramValidationService;
use App\Traits\SafeTelegramMessaging;
use Illuminate\Support\Facades\Log;

class TelegramFeedbackHandler
{
    use SafeTelegramMessaging;
    /**
     * Create a new instance of the TelegramFeedbackHandler.
     *
     * @param  TelegramActionInterface[]  $actions
     */
    public function __construct(
        private TelegramBotService $botService,
        private UserRepositoryInterface $userRepository,
        private TelegramUpdateDTOFactory $dtoFactory,
        private FeedbackLogService $logService,
        private TelegramValidationService $validation,
        private AutocloseChatService $autoCloseService,
        private readonly array $actions,
    ) {}

    /**
     * Handle the incoming request from Telegram.
     *
     *
     * @throws AppLevelException
     * @throws UserLevelException
     */
    public function handle(TelegramFeedbackRequest $request): void
    {
        try {
            $dto = $this->dtoFactory->createFromRequest($request);
            Log::info('Received Telegram FeedbackBot update', ['update' => $dto]);

            $user = $this->userRepository->findOrCreateByTelegramId($dto->from->id, $dto->from);

            $this->logInfo($dto, $user);

            $this->autoCloseService->processTimeoutChats();

            $this->validation->validateUserAccess($user);
            $this->validation->validateWorkingHours();
            $this->validation->validateAccessByRole($dto, $user);

            foreach ($this->actions as $action) {
                assert($action instanceof TelegramActionInterface, 'Action must implement TelegramActionInterface');
                if ($action->canHandle($dto)) {
                    $action->handle($dto, $user);

                    return;
                }
            }

        } catch (AppLevelException $e) {
            $this->logService->error($e, $dto, $user);
        } catch (UserLevelException $e) {
            // Використовуємо безпечну відправку повідомлень
            if (isset($user)) {
                $this->safeSendMessage($user, [
                    'chat_id' => $dto->from->id,
                    'text' => $e->getMessage(),
                ], 'feedback');
            } else {
                Log::warning('UserLevelException without user context', [
                    'chat_id' => $dto->from->id ?? 'unknown',
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    private function logInfo(TelegramUpdateDTO $dto, User $user): void
    {
        $this->logService->info($dto, $user);
    }
}
