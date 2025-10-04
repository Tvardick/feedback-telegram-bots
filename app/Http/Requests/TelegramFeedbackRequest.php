<?php

namespace App\Http\Requests;

use App\Exceptions\AppLevelException;
use Illuminate\Foundation\Http\FormRequest;

class TelegramFeedbackRequest extends FormRequest
{
    protected string $updateType;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function prepareForValidation(): void
    {
        $this->updateType = $this->determinedUpdateType();

        $this->merge(['update_type' => $this->updateType]);

    }

    public function rules(): array
    {
        return match ($this->updateType) {
            'message' => $this->getMessageRules(),
            'callback_query' => $this->getCallbackQueryRules(),
            'edited_message' => $this->getEditedMessageRules(),
            'my_chat_member' => $this->getChatMemberRules(),
            default => [
                'update_id' => 'required|integer',
                'update_type' => 'required|string|in:message,callback_query,edited_message,my_chat_member',
            ]
        };
    }

    public function getUpdateType(): string
    {
        return $this->updateType;
    }

    private function determinedUpdateType(): string
    {
        if ($this->has('message')) {
            return 'message';
        } elseif ($this->has('callback_query')) {
            return 'callback_query';
        } elseif ($this->has('edited_message')) {
            return 'edited_message';
        } elseif ($this->has('my_chat_member')) {
            return 'my_chat_member';
        } else {
            return 'unexpected';
        }
    }

    private function getMessageRules(): array
    {
        return [
            'update_id' => 'required|integer',
            'message.message_id' => 'required|integer',
            'message.from.id' => 'required|integer',
            'message.from.username' => 'nullable|string',
            'message.chat.id' => 'required|integer',
            'message.chat.type' => 'required|string|in:private,group,supergroup,channel',
            'message.from.first_name' => 'required|string',
            'message.text' => 'nullable|string',
            'message.photo' => 'nullable|array',
            'message.document' => 'nullable|array',
            'message.video' => 'nullable|array',
            'message.sticker' => 'nullable|array',
        ];
    }

    private function getCallbackQueryRules(): array
    {
        return [
            'update_id' => 'required|integer',
            'callback_query.id' => 'required|integer',
            'callback_query.from.id' => 'required|integer',
            'callback_query.from.first_name' => 'required|string',
            'callback_query.from.username' => 'nullable|string',
            'callback_query.message.message_id' => 'required|integer',
            'callback_query.message.chat.id' => 'required|integer',
            'callback_query.data' => 'required|string',
        ];
    }

    private function getEditedMessageRules(): array
    {
        return [
            'update_id' => 'required|integer',
            'edited_message.message_id' => 'required|integer',
            'edited_message.from.id' => 'required|integer',
            'edited_message.from.username' => 'nullable|string',
            'edited_message.chat.id' => 'required|integer',
            'edited_message.chat.type' => 'required|string|in:private,group,supergroup,channel',
            'edited_message.from.first_name' => 'required|string',
            'edited_message.text' => 'nullable|string',
        ];
    }

    private function getChatMemberRules(): array
    {
        return [
            'update_id' => 'required|integer',
            'my_chat_member.from.id' => 'required|integer',
            'my_chat_member.from.username' => 'nullable|string',
            'my_chat_member.from.first_name' => 'required|string',
            'my_chat_member.old_chat_member.status' => 'nullable|string',
            'my_chat_member.new_chat_member.status' => 'nullable|string',
        ];
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator): void
    {
        throw new AppLevelException('Invalid Webhook Data', 422, $validator->errors());
    }

    public function isValidUpdateType(): bool
    {
        return in_array($this->updateType, ['message', 'callback_query', 'edited_message', 'my_chat_member']);
    }
}
