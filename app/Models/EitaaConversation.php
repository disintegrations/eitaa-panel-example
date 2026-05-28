<?php

namespace App\Models;

use Database\Factories\EitaaConversationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'eitaa_account_id',
    'eitaa_contact_id',
    'peer_type',
    'peer_id',
    'access_hash',
    'title',
    'username',
    'unread_count',
    'last_message_preview',
    'last_message_at',
    'synced_at',
])]
class EitaaConversation extends Model
{
    /** @use HasFactory<EitaaConversationFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return BelongsTo<EitaaAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(EitaaAccount::class, 'eitaa_account_id');
    }

    /**
     * @return BelongsTo<EitaaContact, $this>
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(EitaaContact::class, 'eitaa_contact_id');
    }

    /**
     * @return HasMany<EitaaMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(EitaaMessage::class);
    }

    public function displayTitle(): string
    {
        return $this->title ?: ($this->username ? '@'.$this->username : $this->peer_id);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_message_at' => 'datetime',
            'synced_at' => 'datetime',
        ];
    }
}
