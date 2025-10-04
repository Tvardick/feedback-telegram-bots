<?php

namespace App\Models;

use App\Enums\BotType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $name
 * @property string $description
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * @method static \Illuminate\Database\Eloquent\Builder|DescriptionButton newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|DescriptionButton newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|DescriptionButton query()
 * @method static \Illuminate\Database\Eloquent\Builder|DescriptionButton whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DescriptionButton whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DescriptionButton whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DescriptionButton whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|DescriptionButton whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class DescriptionButton extends Model
{
    protected $fillable = ['name', 'description', 'bot_type', 'is_active'];

    protected $casts = [
        'bot_type' => BotType::class,
        'is_active' => 'boolean',
    ];

    public function button(): BelongsTo
    {
        return $this->belongsTo(Button::class, 'name', 'name')
            ->where('bot_type', $this->bot_type);
    }

    public function scopeForBot($query, BotType $bot_type)
    {
        return $query->where('bot_type', $bot_type)
            ->where('is_active', true);
    }

    public function getDescription()
    {
        return $this->description ?? "No description available for {$this->name}";
    }
}
