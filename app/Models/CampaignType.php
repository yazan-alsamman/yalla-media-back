<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CampaignType extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'display_name',
        'description',
        'metric_name',
        'rate_per_dollar',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'rate_per_dollar' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }
}
