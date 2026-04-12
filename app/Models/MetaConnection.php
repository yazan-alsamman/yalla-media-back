<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetaConnection extends Model
{
    protected $fillable = [
        'user_id',
        'access_token',
        'token_expires_at',
        'scopes',
        'meta_user_id',
        'last_error',
        'last_ad_accounts_sync_at',
    ];

    protected $hidden = [
        'access_token',
    ];

    protected function casts(): array
    {
        return [
            'token_expires_at' => 'datetime',
            'last_ad_accounts_sync_at' => 'datetime',
            'access_token' => 'encrypted',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
