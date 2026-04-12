<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TopUpMethod extends Model
{
    protected $fillable = [
        'code',
        'name',
        'description',
        'instructions',
        'transfer_hint',
        'requires_proof',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'requires_proof' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function topUpRequests(): HasMany
    {
        return $this->hasMany(TopUpRequest::class, 'top_up_method_id');
    }
}
