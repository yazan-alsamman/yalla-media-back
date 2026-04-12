<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AdAccount;
use App\Models\Campaign;
use App\Models\MetaAd;
use App\Models\MetaAdSet;
use App\Models\CampaignInsight;
use App\Models\MetaAdInsight;
use App\Models\MetaConnection;
use App\Services\Meta\MetaAdAccountSyncService;
use App\Services\Meta\MetaAdStructureSyncService;
use App\Services\Meta\MetaCampaignGraphService;
use App\Services\Meta\MetaInsightsSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MetaApiController extends Controller
{
    public function connection(Request $request): JsonResponse
    {
        $user = $request->user();
        $c = MetaConnection::query()->where('user_id', $user->id)->first();

        return response()->json([
            'success' => true,
            'data' => [
                'connected' => (bool) ($c && $c->access_token),
                'token_expires_at' => $c?->token_expires_at?->toIso8601String(),
                'scopes' => $c?->scopes,
                'meta_user_id' => $c?->meta_user_id,
                'last_error' => $c?->last_error,
                'last_ad_accounts_sync_at' => $c?->last_ad_accounts_sync_at?->toIso8601String(),
            ],
        ]);
    }

    public function disconnect(Request $request): JsonResponse
    {
        MetaConnection::query()->where('user_id', $request->user()->id)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Meta connection removed.',
        ]);
    }

    public function listAdAccounts(Request $request): JsonResponse
    {
        $rows = AdAccount::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('updated_at')
            ->get()
            ->map(fn (AdAccount $a) => [
                'id' => $a->id,
                'meta_ad_account_id' => $a->meta_ad_account_id,
                'name' => $a->name,
                'currency' => $a->currency,
                'account_status' => $a->account_status,
                'status' => $a->status,
                'last_synced_at' => $a->last_synced_at?->toIso8601String(),
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    public function syncAdAccounts(Request $request, MetaAdAccountSyncService $sync): JsonResponse
    {
        try {
            $data = $sync->syncFromGraph($request->user());
        } catch (\Throwable $e) {
            MetaConnection::query()->where('user_id', $request->user()->id)->update([
                'last_error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Ad accounts synced.',
            'data' => $data,
        ]);
    }

    public function graphCampaigns(Request $request, MetaCampaignGraphService $svc): JsonResponse
    {
        $request->validate([
            'ad_account_id' => ['required', 'integer'],
        ]);
        $account = AdAccount::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail((int) $request->query('ad_account_id'));

        $owner = $account->user;
        $rows = $svc->listCampaigns($account, $owner);

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    public function pauseGraphCampaign(Request $request, string $metaCampaignId, MetaCampaignGraphService $svc): JsonResponse
    {
        $data = $request->validate([
            'ad_account_id' => ['required', 'integer'],
        ]);
        $account = AdAccount::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail((int) $data['ad_account_id']);
        $svc->pause($metaCampaignId, $account, $account->user);

        return response()->json([
            'success' => true,
            'message' => 'Campaign paused on Meta.',
        ]);
    }

    public function activateGraphCampaign(Request $request, string $metaCampaignId, MetaCampaignGraphService $svc): JsonResponse
    {
        $data = $request->validate([
            'ad_account_id' => ['required', 'integer'],
        ]);
        $account = AdAccount::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail((int) $data['ad_account_id']);
        $svc->activate($metaCampaignId, $account, $account->user);

        return response()->json([
            'success' => true,
            'message' => 'Campaign activated on Meta.',
        ]);
    }

    public function syncInsights(Request $request, MetaInsightsSyncService $svc): JsonResponse
    {
        $data = $request->validate([
            'campaign_id' => ['required', 'integer'],
        ]);
        $campaign = Campaign::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail((int) $data['campaign_id']);

        try {
            $n = $svc->syncCampaign($campaign, $request->user());
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Insights synced.',
            'data' => ['rows_upserted' => $n],
        ]);
    }

    public function syncAdSets(Request $request, MetaAdStructureSyncService $svc): JsonResponse
    {
        $data = $request->validate([
            'meta_campaign_id' => ['required', 'string', 'max:64'],
            'ad_account_id' => ['required', 'integer'],
        ]);
        $account = AdAccount::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail((int) $data['ad_account_id']);

        try {
            $n = $svc->syncAdSets($data['meta_campaign_id'], $account, $account->user);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data' => ['ad_sets_upserted' => $n],
        ]);
    }

    public function syncAds(Request $request, MetaAdStructureSyncService $svc): JsonResponse
    {
        $data = $request->validate([
            'meta_ad_set_row_id' => ['required', 'integer'],
        ]);
        $adSet = MetaAdSet::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail((int) $data['meta_ad_set_row_id']);

        try {
            $n = $svc->syncAdsForAdSet($adSet, $adSet->adAccount->user);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data' => ['ads_upserted' => $n],
        ]);
    }

    public function storedAdSets(Request $request): JsonResponse
    {
        $request->validate([
            'meta_campaign_id' => ['required', 'string', 'max:64'],
        ]);
        $rows = MetaAdSet::query()
            ->where('user_id', $request->user()->id)
            ->where('meta_campaign_id', $request->query('meta_campaign_id'))
            ->orderBy('name')
            ->get()
            ->map(fn (MetaAdSet $r) => [
                'id' => $r->id,
                'meta_ad_set_id' => $r->meta_ad_set_id,
                'name' => $r->name,
                'status' => $r->status,
                'effective_status' => $r->effective_status,
                'daily_budget' => $r->daily_budget,
                'last_synced_at' => $r->last_synced_at?->toIso8601String(),
            ]);

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    public function campaignInsightSeries(Request $request): JsonResponse
    {
        $request->validate([
            'campaign_id' => ['required', 'integer'],
        ]);
        $campaign = Campaign::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail((int) $request->query('campaign_id'));

        $rows = CampaignInsight::query()
            ->where('campaign_id', $campaign->id)
            ->orderBy('date')
            ->get()
            ->map(fn (CampaignInsight $r) => [
                'date' => $r->date->toDateString(),
                'impressions' => $r->impressions,
                'clicks' => $r->clicks,
                'spend' => (float) $r->spend,
                'ctr' => $r->ctr !== null ? (float) $r->ctr : null,
                'reach' => $r->reach,
            ]);

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    public function syncAdInsights(Request $request, MetaInsightsSyncService $svc): JsonResponse
    {
        $data = $request->validate([
            'meta_ad_row_id' => ['required', 'integer'],
        ]);
        $ad = MetaAd::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail((int) $data['meta_ad_row_id']);

        try {
            $n = $svc->syncMetaAd($ad, $request->user());
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Ad insights synced.',
            'data' => ['rows_upserted' => $n],
        ]);
    }

    public function adInsightSeries(Request $request): JsonResponse
    {
        $request->validate([
            'meta_ad_row_id' => ['required', 'integer'],
        ]);
        $adRowId = (int) $request->query('meta_ad_row_id');
        MetaAd::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($adRowId);

        $rows = MetaAdInsight::query()
            ->where('user_id', $request->user()->id)
            ->where('meta_ad_row_id', $adRowId)
            ->orderBy('date')
            ->get()
            ->map(fn (MetaAdInsight $r) => [
                'date' => $r->date->toDateString(),
                'impressions' => $r->impressions,
                'clicks' => $r->clicks,
                'spend' => (float) $r->spend,
                'ctr' => $r->ctr !== null ? (float) $r->ctr : null,
                'reach' => $r->reach,
                'conversions' => $r->conversions,
            ]);

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    public function storedAds(Request $request): JsonResponse
    {
        $request->validate([
            'meta_ad_set_row_id' => ['required', 'integer'],
        ]);
        $q = MetaAd::query()
            ->where('user_id', $request->user()->id)
            ->where('meta_ad_set_id', (int) $request->query('meta_ad_set_row_id'))
            ->orderBy('name')
            ->get()
            ->map(fn (MetaAd $r) => [
                'id' => $r->id,
                'meta_ad_id' => $r->meta_ad_id,
                'name' => $r->name,
                'status' => $r->status,
                'effective_status' => $r->effective_status,
                'creative_summary' => $r->creative_summary,
                'last_synced_at' => $r->last_synced_at?->toIso8601String(),
            ]);

        return response()->json([
            'success' => true,
            'data' => $q,
        ]);
    }
}
