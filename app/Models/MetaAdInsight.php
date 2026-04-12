<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetaAdInsight extends Model
{
    protected $table = 'meta_ad_insights';

    protected $fillable = [
        'user_id',
        'meta_ad_row_id',
        'date',
        'impressions',
        'clicks',
        'reach',
        'spend',
        'ctr',
        'conversions',
        'raw_data',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'spend' => 'decimal:4',
            'ctr' => 'decimal:6',
            'raw_data' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function metaAd(): BelongsTo
    {
        return $this->belongsTo(MetaAd::class, 'meta_ad_row_id');
    }
}
