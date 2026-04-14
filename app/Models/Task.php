<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Task extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'title',
        'description',
        'type',
        'status',
        'priority',
        'assigned_to',
        'campaign_id',
        'ad_account_id',
        'receipt_id',
        'transaction_id',
        'top_up_request_id',
        'created_by',
        'notes',
        'due_date',
        'escalation_level',
        'sla_first_breached_at',
        'started_at',
        'completed_at',
        'workflow_instance_id',
        'workflow_stage_id',
        'subscription_request_id',
        'account_request_id',
        'priority_source',
        'priority_set_by',
        'priority_locked_at',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'datetime',
            'sla_first_breached_at' => 'datetime',
            'escalation_level' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'priority_locked_at' => 'datetime',
        ];
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function adAccount(): BelongsTo
    {
        return $this->belongsTo(AdAccount::class);
    }

    public function creditTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }

    public function topUpRequest(): BelongsTo
    {
        return $this->belongsTo(TopUpRequest::class, 'top_up_request_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function workflowInstance(): BelongsTo
    {
        return $this->belongsTo(WorkflowInstance::class, 'workflow_instance_id');
    }

    public function workflowStage(): BelongsTo
    {
        return $this->belongsTo(WorkflowStage::class, 'workflow_stage_id');
    }

    public function subscriptionRequest(): BelongsTo
    {
        return $this->belongsTo(SubscriptionRequest::class, 'subscription_request_id');
    }

    public function accountRequest(): BelongsTo
    {
        return $this->belongsTo(AccountRequest::class, 'account_request_id');
    }

    public function prioritySetBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'priority_set_by');
    }
}
