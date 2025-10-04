<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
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
 *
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
 *
 * @property string $has_access
 *
 * @method static Builder|User supportsWithAccess()
 * @method static Builder|User supportsWithoutAccess()
 * @method static Builder|User whereHasAccess($value)
 *
 * @mixin \Eloquent
 */
class User extends Model
{
    use HasFactory;
    use HasUuids;

    protected $keyType = 'string';

    protected $fillable = ['telegram_chat_id', 'username', 'status', 'has_account', 'role', 'has_access'];

    protected $hidden = ['user_id', 'id'];

    public $incrementing = false;

    public function messages(): HasMany
    {
        return $this->hasMany('App\\Models\\Textlog', 'user_id');
    }

    public function chatHistories(): HasMany
    {
        return $this->hasMany('App\\Models\\ChatHistory', 'user_id');
    }

    public function groupState(): HasOne
    {
        return $this->hasOne(GroupState::class);
    }

    public function paymentReminder(): HasOne
    {
        return $this->hasOne(\App\Models\PaymentReminder::class);
    }

    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'status' => UserStatus::class,
            'has_access' => 'boolean',
            'has_account' => 'boolean',
        ];
    }

    /**
     * Scope a query to only include users with a specific role.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     */
    public function scopeSupportsWithAccess($query): Builder
    {
        return $query->where('role', UserRole::SUPPORT)
            ->where('has_access', true);
    }

    /**
     * Scope a query to only include users with a specific role.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     */
    public function scopeSupportsWithoutAccess($query): Builder
    {
        return $query->where('role', UserRole::SUPPORT)
            ->where('has_access', false);
    }

    public function scopeActiveUsers($query): Builder
    {
        return $query->whereIn('status', UserStatus::activeStatuses());
    }

    public function scopeInChat($query): Builder
    {
        return $query->where(function ($q) {
            $q->where('status', UserStatus::CHATTING)
                ->orWhere('status', UserStatus::WAITING);
        });
    }

    public function isAdmin(): bool
    {
        return $this->role->isAdmin();
    }

    public function isSupport(): bool
    {
        return $this->role->isSupport();
    }

    public function isCustomer(): bool
    {
        return $this->role->isCustomer();
    }

    public function canProvideSupport(): bool
    {
        return $this->role->canProvideSupport();
    }

    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    public function isInChat(): bool
    {
        return $this->status->isInChat();
    }

    public function changeStatus(UserStatus $newStatus): void
    {
        $this->update(['status' => $newStatus]);
    }

    public function changeRole(UserRole $newRole): void
    {
        $this->update(['role' => $newRole]);
    }

    public function hasAccount(): bool
    {
        return $this->has_account;
    }
}
