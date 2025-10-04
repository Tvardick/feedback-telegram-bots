<?php

// @formatter:off
// phpcs:ignoreFile
/**
 * A helper file for your Eloquent Models
 * Copy the phpDocs from this file to the correct Model,
 * And remove them from this file, to prevent double declarations.
 *
 * @author Barry vd. Heuvel <barryvdh@gmail.com>
 */


namespace App\Models{
/**
 * 
 *
 * @property int $id
 * @property string $name
 * @property string $buttons
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @method static \Illuminate\Database\Eloquent\Builder|Button newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Button newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Button query()
 * @method static \Illuminate\Database\Eloquent\Builder|Button whereButtons($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Button whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Button whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Button whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Button whereUpdatedAt($value)
 * @mixin \Eloquent
 */
	class Button extends \Eloquent {}
}

namespace App\Models{
/**
 * 
 *
 * @property int $id
 * @property int|null $group_id
 * @property string|null $user_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property string|null $closed_at
 * @property-read \App\Models\Group|null $group
 * @property-read \App\Models\User|null $user
 * @method static \Illuminate\Database\Eloquent\Builder|ChatHistory newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|ChatHistory newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|ChatHistory query()
 * @method static \Illuminate\Database\Eloquent\Builder|ChatHistory whereClosedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ChatHistory whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ChatHistory whereGroupId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ChatHistory whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ChatHistory whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ChatHistory whereUserId($value)
 * @mixin \Eloquent
 */
	class ChatHistory extends \Eloquent {}
}

namespace App\Models{
/**
 * 
 *
 * @property int $id
 * @property string $name
 * @property string $description
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @method static \Illuminate\Database\Eloquent\Builder|DescriptionButton newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|DescriptionButton newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|DescriptionButton query()
 * @method static \Illuminate\Database\Eloquent\Builder|DescriptionButton whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DescriptionButton whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DescriptionButton whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DescriptionButton whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DescriptionButton whereUpdatedAt($value)
 * @mixin \Eloquent
 */
	class DescriptionButton extends \Eloquent {}
}

namespace App\Models{
/**
 * 
 *
 * @property int $id
 * @property string $invite_link
 * @property string $chat_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property string $name
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ChatHistory> $history
 * @property-read int|null $history_count
 * @property-read \App\Models\GroupState|null $state
 * @method static \Illuminate\Database\Eloquent\Builder|Group newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Group newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Group query()
 * @method static \Illuminate\Database\Eloquent\Builder|Group whereChatId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Group whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Group whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Group whereInviteLink($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Group whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Group whereUpdatedAt($value)
 * @mixin \Eloquent
 */
	class Group extends \Eloquent {}
}

namespace App\Models{
/**
 * 
 *
 * @property string $id
 * @property int $group_id
 * @property string $user_id
 * @property string $state
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Group $group
 * @property-read \App\Models\User $user
 * @method static \Illuminate\Database\Eloquent\Builder|GroupState newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|GroupState newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|GroupState query()
 * @method static \Illuminate\Database\Eloquent\Builder|GroupState whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|GroupState whereGroupId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|GroupState whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|GroupState whereState($value)
 * @method static \Illuminate\Database\Eloquent\Builder|GroupState whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|GroupState whereUserId($value)
 * @mixin \Eloquent
 */
	class GroupState extends \Eloquent {}
}

namespace App\Models{
/**
 * 
 *
 * @property string $id
 * @property string $user_id
 * @property string|null $text
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property int $message_id
 * @method static \Illuminate\Database\Eloquent\Builder|Textlog newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Textlog newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Textlog query()
 * @method static \Illuminate\Database\Eloquent\Builder|Textlog whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Textlog whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Textlog whereMessageId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Textlog whereText($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Textlog whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Textlog whereUserId($value)
 * @mixin \Eloquent
 */
	class Textlog extends \Eloquent {}
}

namespace App\Models{
/**
 * 
 *
 * @property string $id
 * @property string $telegram_chat_id
 * @property string $username
 * @property string $state
 * @property int $has_account
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property string $role
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ChatHistory> $chatHistories
 * @property-read int|null $chat_histories_count
 * @property-read \App\Models\GroupState|null $groupState
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Textlog> $messages
 * @property-read int|null $messages_count
 * @method static \Database\Factories\UserFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder|User newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|User newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|User query()
 * @method static \Illuminate\Database\Eloquent\Builder|User whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User whereHasAccount($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User whereRole($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User whereState($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User whereTelegramChatId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|User whereUsername($value)
 * @property string $has_access
 * @method static Builder|User supportsWithAccess()
 * @method static Builder|User supportsWithoutAccess()
 * @method static Builder|User whereHasAccess($value)
 * @mixin \Eloquent
 */
	class User extends \Eloquent {}
}

