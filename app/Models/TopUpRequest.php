<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TopUpRequest extends Model
{
    protected $fillable = [
        'user_id',
        'amount',
        'notes',
        'payment_method',
        'top_up_method_id',
        'proof_path',
        'status',
        'reject_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function topUpMethod(): BelongsTo
    {
        return $this->belongsTo(TopUpMethod::class, 'top_up_method_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'top_up_request_id');
    }
}
