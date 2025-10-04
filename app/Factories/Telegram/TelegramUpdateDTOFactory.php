<?php

namespace App\Factories\Telegram;

use App\DTO\Telegram\CallbackQueryUpdateDTO;
use App\DTO\Telegram\ChatMemberUpdateDTO;
use App\DTO\Telegram\EditedMessageUpdateDTO;
use App\DTO\Telegram\MessageUpdateDTO;
use App\DTO\Telegram\TelegramUpdateDTO;
use App\DTO\Telegram\TelegramUserDTO;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class TelegramUpdateDTOFactory
{
    public function createFromRequest(FormRequest $request): TelegramUpdateDTO
    {
        if (! $request->isValidUpdateType()) {
            throw new InvalidArgumentException(
                "Cannot create DTO for update type {$request->getUpdateType()}"
            );
        }

        $validatedData = $request->validated();
        Log::debug('Creating TelegramUpdateDTO', [
            'update_type' => $request->getUpdateType(),
            'data' => $validatedData,
        ]);

        return match ($request->getUpdateType()) {
            'message' => $this->createMessageDTO($validatedData),
            'callback_query' => $this->createCallbackQueryDTO($validatedData),
            'edited_message' => $this->createEditedMessageDTO($validatedData),
            'my_chat_member' => $this->createChatMemberDTO($validatedData),
            default => throw new InvalidArgumentException(
                "Unsupported update type: {$request->getUpdateType()}"
            )
        };
    }

    private function createMessageDTO(array $data)
    {
        $user_dto = $this->createUserDTO($data['message']);

        return new MessageUpdateDTO(
            update_id: $data['update_id'],
            from: $user_dto,
            chat_id: $data['message']['chat']['id'],
            message_id: $data['message']['message_id'],
            text: $data['message']['text'] ?? null,
            chat_type: $data['message']['chat']['type'] ?? 'private',
            photo: $data['message']['photo'] ?? null,
            document: $data['message']['document'] ?? null,
            video: $data['message']['video'] ?? null,
            caption: $data['message']['caption'] ?? null,
            sticker: $data['message']['sticker'] ?? null,
        );
    }

    private function createCallbackQueryDTO(array $data)
    {
        Log::debug('Creating CallbackQueryUpdateDTO', [
            'update_id' => $data['update_id'],
            'callback_query' => $data['callback_query'],
        ]);
        $user_dto = $this->createUserDTO($data['callback_query']);

        return new CallbackQueryUpdateDTO(
            update_id: $data['update_id'],
            callback_query_id: $data['callback_query']['id'],
            from: $user_dto,
            chat_id: $data['callback_query']['message']['chat']['id'],
            message_id: $data['callback_query']['message']['message_id'],
            data: $data['callback_query']['data'] ?? null,
        );
    }

    private function createEditedMessageDTO(array $data)
    {
        $user_dto = $this->createUserDTO($data['edited_message']);

        return new EditedMessageUpdateDTO(
            update_id: $data['update_id'],
            from: $user_dto,
            chat_id: $data['edited_message']['chat']['id'],
            chat_type: $data['edited_message']['chat']['type'],
            message_id: $data['edited_message']['message_id'],
            text: $data['edited_message']['text'],
        );
    }

    private function createChatMemberDTO(array $data)
    {
        $user_dto = $this->createUserDTO($data['my_chat_member']);

        return new ChatMemberUpdateDTO(
            update_id: $data['update_id'],
            chat_id: $data['my_chat_member']['from']['id'],
            from: $user_dto,
            new_status: $data['my_chat_member']['new_chat_member']['status'] ?? null,
            old_status: $data['my_chat_member']['old_chat_member']['status'] ?? null,
        );
    }

    private function createUserDTO(array $data)
    {
        return new TelegramUserDTO(
            id: $data['from']['id'] ?? 0,
            first_name: $data['from']['first_name'],
            username: $data['from']['username'] ?? null,
        );
    }
}
