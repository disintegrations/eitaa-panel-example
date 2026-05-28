<?php

namespace App\Models;

use Database\Factories\EitaaMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'eitaa_conversation_id',
    'eitaa_message_id',
    'sender_eitaa_user_id',
    'outgoing',
    'body',
    'status',
    'failure_reason',
    'raw_payload',
    'sent_at',
])]
class EitaaMessage extends Model
{
    /** @use HasFactory<EitaaMessageFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return BelongsTo<EitaaConversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(EitaaConversation::class, 'eitaa_conversation_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'outgoing' => 'boolean',
            'raw_payload' => 'array',
            'sent_at' => 'datetime',
        ];
    }
}
