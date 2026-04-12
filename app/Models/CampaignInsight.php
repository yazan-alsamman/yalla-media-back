<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampaignInsight extends Model
{
    protected $fillable = [
        'campaign_id',
        'ad_account_id',
        'date',
        'impressions',
        'clicks',
        'reach',
        'spend',
        'cpc',
        'cpm',
        'ctr',
        'conversions',
        'cost_per_conversion',
        'messages',
        'link_clicks',
        'post_engagements',
        'video_views',
        'frequency',
        'raw_data',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'spend' => 'decimal:4',
            'cpc' => 'decimal:4',
            'cpm' => 'decimal:4',
            'ctr' => 'decimal:4',
            'cost_per_conversion' => 'decimal:4',
            'frequency' => 'decimal:4',
            'raw_data' => 'array',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function adAccount(): BelongsTo
    {
        return $this->belongsTo(AdAccount::class);
    }
}
