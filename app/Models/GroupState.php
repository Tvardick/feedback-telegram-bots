<?php

namespace App\Models;

use App\Enums\GroupStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property int $group_id
 * @property string $user_id
 * @property string $state
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Group $group
 * @property-read \App\Models\User $user
 *
 * @method static \Illuminate\Database\Eloquent\Builder|GroupState newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|GroupState newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|GroupState query()
 * @method static \Illuminate\Database\Eloquent\Builder|GroupState whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|GroupState whereGroupId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|GroupState whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|GroupState whereState($value)
 * @method static \Illuminate\Database\Eloquent\Builder|GroupState whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|GroupState whereUserId($value)
 *
 * @mixin \Eloquent
 */
class GroupState extends Model
{
    use HasFactory, HasUuids;

    protected $keyType = 'string';

    protected $fillable = ['group_id', 'user_id', 'state'];

    protected $hidden = ['id'];

    public $incrementing = false;

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return [
            'state' => GroupStatus::class,
        ];
    }
}
