<?php

namespace App\Models;

use App\Enums\ChatHistoryState;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $group_id
 * @property string|null $user_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property string|null $closed_at
 * @property-read \App\Models\Group|null $group
 * @property-read \App\Models\User|null $user
 *
 * @method static \Illuminate\Database\Eloquent\Builder|ChatHistory newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|ChatHistory newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|ChatHistory query()
 * @method static \Illuminate\Database\Eloquent\Builder|ChatHistory whereClosedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ChatHistory whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ChatHistory whereGroupId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ChatHistory whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ChatHistory whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ChatHistory whereUserId($value)
 *
 * @mixin \Eloquent
 */
class ChatHistory extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'group_id', 'state', 'closed_at'];

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function casts(): array
    {
        return [
            'state' => ChatHistoryState::class,
            'closed_at' => 'datetime',
        ];
    }
}
