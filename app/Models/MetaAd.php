<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MetaAd extends Model
{
    protected $table = 'meta_ads';

    protected $fillable = [
        'user_id',
        'ad_account_id',
        'meta_ad_set_id',
        'meta_ad_id',
        'name',
        'status',
        'effective_status',
        'creative_summary',
        'raw_snapshot',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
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

    public function adSet(): BelongsTo
    {
        return $this->belongsTo(MetaAdSet::class, 'meta_ad_set_id');
    }

    public function insights(): HasMany
    {
        return $this->hasMany(MetaAdInsight::class, 'meta_ad_row_id');
    }
}
