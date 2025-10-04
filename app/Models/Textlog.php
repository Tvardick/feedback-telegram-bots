<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $user_id
 * @property string|null $text
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property int $message_id
 *
 * @method static \Illuminate\Database\Eloquent\Builder|Textlog newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Textlog newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Textlog query()
 * @method static \Illuminate\Database\Eloquent\Builder|Textlog whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Textlog whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Textlog whereMessageId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Textlog whereText($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Textlog whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Textlog whereUserId($value)
 *
 * @mixin \Eloquent
 */
class Textlog extends Model
{
    use HasUuids;

    /**
     * The data type of the auto-incrementing ID.
     *
     * @var string
     */
    protected $keyType = 'string';

    /**
     * Indicates if the model's ID is auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = false;

    protected $fillable = ['user_id', 'text', 'message_id'];

    protected $hidden = ['id', 'user_id'];

    public function creator()
    {
        return $this->belognsTo('App\\Models\\User', 'user_id');
    }
}
