<?php

namespace App\Models;

use Database\Factories\EitaaContactFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'eitaa_account_id',
    'eitaa_user_id',
    'access_hash',
    'phone',
    'username',
    'first_name',
    'last_name',
    'is_self',
    'is_contact',
    'is_mutual_contact',
])]
class EitaaContact extends Model
{
    /** @use HasFactory<EitaaContactFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return BelongsTo<EitaaAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(EitaaAccount::class, 'eitaa_account_id');
    }

    public function displayName(): string
    {
        $name = trim(implode(' ', array_filter([$this->first_name, $this->last_name])));

        if ($name !== '') {
            return $name;
        }

        return $this->username !== null && $this->username !== ''
            ? '@'.$this->username
            : ($this->phone ?? $this->eitaa_user_id);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_self' => 'boolean',
            'is_contact' => 'boolean',
            'is_mutual_contact' => 'boolean',
        ];
    }
}
