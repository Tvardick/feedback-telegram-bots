<?php

namespace App\Models;

use App\Enums\BotType;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property string $name
 * @property string $buttons
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * @method static \Illuminate\Database\Eloquent\Builder|Button newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Button newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Button query()
 * @method static \Illuminate\Database\Eloquent\Builder|Button whereButtons($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Button whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Button whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Button whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Button whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class Button extends Model
{
    protected $fillable = ['name', 'buttons', 'bot_type', 'columns', 'is_active'];

    protected $casts = [
        'bot_type' => BotType::class,
        'buttons' => 'array',
        'columns' => 'integer',
        'is_active' => 'boolean',
    ];

    public function getButtons(): array
    {
        if (is_array($this->buttons)) {
            \Log::warning("Invalid buttons format for button ID {$this->id}. Expected array, got: ".gettype($this->buttons));

            return [];
        }

        return $this->buttons;
    }

    public function description(): HasOne
    {
        return $this->hasOne(DescriptionButton::class, 'name', 'name')
            ->where('bot_type', $this->bot_type);
    }

    public function scopeForBot($query, BotType $bot_type): Builder
    {
        return $query->where('bot_type', $bot_type)
            ->where('is_active', true);
    }

    public function createKeyboard()
    {
        $buttons = $this->buttons;

        if (empty($buttons)) {
            throw new \InvalidArgumentException("Buttons cannot be empty for button ID {$this->id}");

            return null;
        }

        return \App\Helpers\Telegram\Keyboard::make()
            ->inline()
            ->rowBuilder($buttons, $this->columns);
    }
}
