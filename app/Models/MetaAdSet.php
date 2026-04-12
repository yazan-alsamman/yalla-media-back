<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MetaAdSet extends Model
{
    protected $table = 'meta_ad_sets';

    protected $fillable = [
        'user_id',
        'ad_account_id',
        'meta_campaign_id',
        'meta_ad_set_id',
        'name',
        'status',
        'effective_status',
        'daily_budget',
        'raw_snapshot',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'daily_budget' => 'decimal:2',
            'raw_snapshot' => 'array',
            'last_synced_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function adAccount(): BelongsTo
    {
        return $this->belongsTo(AdAccount::class, 'ad_account_id');
    }

    public function ads(): HasMany
    {
        return $this->hasMany(MetaAd::class, 'meta_ad_set_id');
    }
}
