<?php

namespace App\Services;

use App\Models\Campaign;
use Illuminate\Database\Eloquent\Builder;

/**
 * Single source of truth for employee-facing campaign JSON (list, show, task nested campaign).
 */
final class EmployeeCampaignPayloadService
{
    public static function applyToQuery(Builder $query): Builder
    {
        return $query
            ->withSum('insights as insights_sum_clicks', 'clicks')
            ->withSum('insights as insights_sum_impressions', 'impressions')
            ->withSum('insights as insights_sum_spend', 'spend')
            ->withSum('insights as insights_sum_reach', 'reach')
            ->withSum('insights as insights_sum_conversions', 'conversions');
    }

    public static function loadAggregatesOnModel(Campaign $campaign): void
    {
        $campaign->loadSum('insights as insights_sum_clicks', 'clicks');
        $campaign->loadSum('insights as insights_sum_impressions', 'impressions');
        $campaign->loadSum('insights as insights_sum_spend', 'spend');
        $campaign->loadSum('insights as insights_sum_reach', 'reach');
        $campaign->loadSum('insights as insights_sum_conversions', 'conversions');
    }

    public static function serialize(Campaign $c): array
    {
        $c->loadMissing(['user:id,name,email', 'adAccount', 'campaignType']);

        return [
            'id' => $c->id,
            'user_id' => $c->user_id,
            'customer_name' => $c->user?->name,
            'customer_email' => $c->user?->email,
            'ad_account_id' => $c->ad_account_id,
            'campaign_type_id' => $c->campaign_type_id,
            'campaign_type' => $c->campaignType ? [
                'id' => $c->campaignType->id,
                'name' => $c->campaignType->name,
                'display_name' => $c->campaignType->display_name ?? $c->campaignType->name,
            ] : null,
            'name' => $c->name,
            'description' => $c->description,
            'budget' => (float) $c->budget,
            'commission_amount' => $c->commission_amount !== null ? (float) $c->commission_amount : null,
            'total_amount' => $c->total_amount !== null ? (float) $c->total_amount : null,
            'billing_prepaid_at' => $c->billing_prepaid_at?->toIso8601String(),
            'daily_budget' => $c->daily_budget !== null ? (float) $c->daily_budget : null,
            'start_date' => $c->start_date?->toDateString(),
            'end_date' => $c->end_date?->toDateString(),
            'status' => $c->status,
            'meta_link' => $c->meta_link,
            'meta_campaign_id' => $c->meta_campaign_id,
            'last_synced_at' => $c->last_synced_at?->toIso8601String(),
            'reject_reason' => $c->rejection_reason,
            'clicks' => (int) ($c->insights_sum_clicks ?? 0),
            'impressions' => (int) ($c->insights_sum_impressions ?? 0),
            'meta_insights_spend' => (float) ($c->insights_sum_spend ?? 0),
            'reach' => (int) ($c->insights_sum_reach ?? 0),
            'conversions' => (int) ($c->insights_sum_conversions ?? 0),
            'spend' => (float) ($c->amount_spent ?? 0),
            'created_at' => $c->created_at?->toIso8601String(),
            'updated_at' => $c->updated_at?->toIso8601String(),
        ];
    }
}
