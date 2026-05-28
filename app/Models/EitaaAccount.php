<?php

namespace App\Models;

use Database\Factories\EitaaAccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'user_id',
    'eitaa_user_id',
    'access_hash',
    'phone',
    'username',
    'first_name',
    'last_name',
    'token',
    'imei',
    'status',
    'token_refreshed_at',
    'contacts_synced_at',
    'dialogs_synced_at',
])]
class EitaaAccount extends Model
{
    /** @use HasFactory<EitaaAccountFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<EitaaContact, $this>
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(EitaaContact::class);
    }

    /**
     * @return HasMany<EitaaConversation, $this>
     */
    public function conversations(): HasMany
    {
        return $this->hasMany(EitaaConversation::class);
    }

    public function displayName(): string
    {
        $name = trim(implode(' ', array_filter([$this->first_name, $this->last_name])));

        if ($name !== '') {
            return $name;
        }

        return $this->username !== null && $this->username !== ''
            ? '@'.$this->username
            : $this->phone;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'token' => 'encrypted',
            'imei' => 'encrypted',
            'token_refreshed_at' => 'datetime',
            'contacts_synced_at' => 'datetime',
            'dialogs_synced_at' => 'datetime',
        ];
    }
}
