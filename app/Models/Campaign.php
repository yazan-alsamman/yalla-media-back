<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Campaign extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'ad_account_id',
        'campaign_type_id',
        'meta_campaign_id',
        'meta_link',
        'name',
        'description',
        'status',
        'budget',
        'commission_amount',
        'total_amount',
        'daily_budget',
        'amount_spent',
        'start_date',
        'end_date',
        'objective',
        'targeting',
        'creatives',
        'rejection_reason',
        'reviewed_by',
        'reviewed_at',
        'last_synced_at',
        'billing_prepaid_at',
        'commission_collected_at',
    ];

    protected function casts(): array
    {
        return [
            'budget' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'daily_budget' => 'decimal:2',
            'amount_spent' => 'decimal:2',
            'start_date' => 'date',
            'end_date' => 'date',
            'targeting' => 'array',
            'creatives' => 'array',
            'reviewed_at' => 'datetime',
            'last_synced_at' => 'datetime',
            'billing_prepaid_at' => 'datetime',
            'commission_collected_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function adAccount(): BelongsTo
    {
        return $this->belongsTo(AdAccount::class);
    }

    public function campaignType(): BelongsTo
    {
        return $this->belongsTo(CampaignType::class);
    }

    public function insights(): HasMany
    {
        return $this->hasMany(CampaignInsight::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }
}
