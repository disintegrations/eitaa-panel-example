<?php

namespace App\Models;

use Database\Factories\EitaaAccountLoginAttemptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

#[Fillable([
    'user_id',
    'phone',
    'phone_code_hash',
    'imei',
    'status',
    'expires_at',
    'completed_at',
])]
class EitaaAccountLoginAttempt extends Model
{
    /** @use HasFactory<EitaaAccountLoginAttemptFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hasExpired(): bool
    {
        return $this->expires_at instanceof Carbon && $this->expires_at->isPast();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'phone_code_hash' => 'encrypted',
            'imei' => 'encrypted',
            'expires_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }
}
