<?php

namespace App\Http\Controllers\Api\Employee;

use App\Events\CampaignActivated;
use App\Events\CampaignLinked;
use App\Http\Controllers\Controller;
use App\Jobs\SendNotificationJob;
use App\Models\Campaign;
use App\Models\CampaignInsight;
use App\Models\AdAccount;
use App\Exceptions\InsufficientBalanceException;
use App\Services\CampaignPrepaidBillingService;
use App\Services\EmployeeCampaignPayloadService;
use App\Services\Meta\MetaCampaignGraphService;
use App\Services\TaskAutomationService;
use App\Services\Meta\MetaInsightsSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class CampaignManagementController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = EmployeeCampaignPayloadService::applyToQuery(
            Campaign::query()->with(['user:id,name,email', 'adAccount', 'campaignType'])
        );

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }
        if ($request->filled('search')) {
            $raw = (string) $request->string('search');
            $term = '%'.addcslashes($raw, '%_\\').'%';
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                    ->orWhereHas('user', function ($uq) use ($term) {
                        $uq->where('name', 'like', $term)
                            ->orWhere('email', 'like', $term);
                    });
            });
        }

        $perPage = min(100, max(5, (int) $request->get('per_page', 20)));
        // Newest requests first (demo / bulk updates must not hide fresh app submissions).
        $paginator = $query->orderByDesc('created_at')->orderByDesc('id')->paginate($perPage);

        $data = collect($paginator->items())->map(fn (Campaign $c) => EmployeeCampaignPayloadService::serialize($c))->values();

        return response()->json([
            'success' => true,
            'data' => $data,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function pending(): JsonResponse
    {
        $items = EmployeeCampaignPayloadService::applyToQuery(
            Campaign::query()
                ->whereIn('status', ['pending_approval', 'pending_linking'])
                ->with(['user:id,name,email', 'adAccount', 'campaignType'])
        )
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $items->map(fn (Campaign $c) => EmployeeCampaignPayloadService::serialize($c))->values(),
        ]);
    }

    public function show(int|string $id): JsonResponse
    {
        $campaign = EmployeeCampaignPayloadService::applyToQuery(
            Campaign::query()->with(['user:id,name,email', 'adAccount', 'campaignType'])
        )->findOrFail((int) $id);

        return response()->json([
            'success' => true,
            'data' => EmployeeCampaignPayloadService::serialize($campaign),
        ]);
    }

    public function approve(Request $request, int|string $id): JsonResponse
    {
        $data = $request->validate([
            'meta_link' => ['nullable', 'string', 'max:2048'],
        ]);

        $campaign = Campaign::query()->findOrFail((int) $id);

        if ($campaign->status === 'pending_linking') {
            return response()->json([
                'success' => false,
                'message' => 'Use complete-linking for campaigns pending Meta account linking',
            ], 422);
        }
        if ($campaign->status !== 'pending_approval') {
            return response()->json([
                'success' => false,
                'message' => 'Campaign is not pending approval',
            ], 422);
        }

        try {
            CampaignPrepaidBillingService::chargeOnActivation($campaign, (int) $request->user()->id);
        } catch (InsufficientBalanceException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        $campaign->refresh();

        $campaign->update([
            'status' => 'active',
            'meta_link' => $data['meta_link'] ?? $campaign->meta_link,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'rejection_reason' => null,
        ]);

        $campaign->refresh();
        $campaign->load(['user:id,name,email', 'adAccount', 'campaignType']);
        EmployeeCampaignPayloadService::loadAggregatesOnModel($campaign);

        event(new CampaignActivated((int) $campaign->id, (int) $request->user()->id, 'approve'));

        return response()->json([
            'success' => true,
            'message' => 'Campaign approved',
            'data' => EmployeeCampaignPayloadService::serialize($campaign),
        ]);
    }

    public function reject(Request $request, int|string $id): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        $campaign = Campaign::query()->findOrFail((int) $id);

        $campaign->update([
            'status' => 'rejected',
            'rejection_reason' => $data['reason'],
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $campaign->refresh();
        $campaign->load(['user:id,name,email', 'adAccount', 'campaignType']);
        EmployeeCampaignPayloadService::loadAggregatesOnModel($campaign);

        SendNotificationJob::dispatch(
            (int) $campaign->user_id,
            'campaign',
            'Campaign rejected',
            $data['reason']
        );

        TaskAutomationService::cancelCampaignWorkflowTasks((int) $campaign->id, $data['reason']);

        return response()->json([
            'success' => true,
            'message' => 'Campaign rejected',
            'data' => EmployeeCampaignPayloadService::serialize($campaign),
        ]);
    }

    public function completeLinking(Request $request, int|string $id): JsonResponse
    {
        $data = $request->validate([
            'meta_link' => ['required', 'string', 'max:2048'],
            'ad_account_id' => ['nullable', 'integer', 'exists:ad_accounts,id'],
        ]);

        $campaign = Campaign::query()->with('user')->findOrFail((int) $id);

        if ($campaign->status !== 'pending_linking') {
            return response()->json([
                'success' => false,
                'message' => 'Campaign is not pending Meta linking',
            ], 422);
        }

        $adId = $campaign->ad_account_id;
        if (! empty($data['ad_account_id'])) {
            $acc = AdAccount::query()
                ->where('id', $data['ad_account_id'])
                ->where('user_id', $campaign->user_id)
                ->first();
            if (! $acc) {
                throw ValidationException::withMessages([
                    'ad_account_id' => ['Ad account does not belong to this customer.'],
                ]);
            }
            $adId = $acc->id;
        }

        try {
            CampaignPrepaidBillingService::chargeOnActivation($campaign, (int) $request->user()->id);
        } catch (InsufficientBalanceException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        $campaign->refresh();

        $campaign->update([
            'status' => 'active',
            'meta_link' => trim($data['meta_link']),
            'ad_account_id' => $adId,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'rejection_reason' => null,
        ]);

        $campaign->refresh();
        event(new CampaignLinked((int) $campaign->id, (int) $request->user()->id));
        event(new CampaignActivated((int) $campaign->id, (int) $request->user()->id, 'complete_linking'));

        $campaign->load(['user:id,name,email', 'adAccount', 'campaignType']);
        EmployeeCampaignPayloadService::loadAggregatesOnModel($campaign);

        return response()->json([
            'success' => true,
            'message' => 'Linking completed',
            'data' => EmployeeCampaignPayloadService::serialize($campaign),
        ]);
    }

    public function storedInsights(int|string $id): JsonResponse
    {
        $campaign = Campaign::query()->findOrFail((int) $id);
        $rows = CampaignInsight::query()
            ->where('campaign_id', $campaign->id)
            ->orderByDesc('date')
            ->limit(90)
            ->get()
            ->map(fn (CampaignInsight $r) => [
                'date' => $r->date?->toDateString(),
                'impressions' => (int) $r->impressions,
                'clicks' => (int) $r->clicks,
                'spend' => (float) $r->spend,
                'reach' => (int) $r->reach,
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    public function pause(int|string $id): JsonResponse
    {
        $campaign = Campaign::query()->with(['adAccount', 'user'])->findOrFail((int) $id);
        $campaign->update(['status' => 'paused']);
        if ($campaign->meta_campaign_id && $campaign->adAccount && $campaign->user) {
            try {
                app(MetaCampaignGraphService::class)->pause((string) $campaign->meta_campaign_id, $campaign->adAccount, $campaign->user);
            } catch (\Throwable $e) {
                Log::channel('meta')->warning('meta.campaign.pause_failed', [
                    'campaign_id' => $campaign->id,
                    'message' => $e->getMessage(),
                ]);
            }
        }
        $campaign->load(['user:id,name,email', 'adAccount', 'campaignType']);
        EmployeeCampaignPayloadService::loadAggregatesOnModel($campaign);

        return response()->json([
            'success' => true,
            'message' => 'Campaign paused',
            'data' => EmployeeCampaignPayloadService::serialize($campaign),
        ]);
    }

    public function resume(int|string $id): JsonResponse
    {
        $campaign = Campaign::query()->with(['adAccount', 'user'])->findOrFail((int) $id);
        if ($campaign->status === 'rejected') {
            throw ValidationException::withMessages([
                'status' => ['Cannot resume a rejected campaign.'],
            ]);
        }
        $campaign->update(['status' => 'active']);
        if ($campaign->meta_campaign_id && $campaign->adAccount && $campaign->user) {
            try {
                app(MetaCampaignGraphService::class)->activate((string) $campaign->meta_campaign_id, $campaign->adAccount, $campaign->user);
            } catch (\Throwable $e) {
                Log::channel('meta')->warning('meta.campaign.activate_failed', [
                    'campaign_id' => $campaign->id,
                    'message' => $e->getMessage(),
                ]);
            }
        }
        $campaign->load(['user:id,name,email', 'adAccount', 'campaignType']);
        EmployeeCampaignPayloadService::loadAggregatesOnModel($campaign);

        return response()->json([
            'success' => true,
            'message' => 'Campaign resumed',
            'data' => EmployeeCampaignPayloadService::serialize($campaign),
        ]);
    }

    public function setMetaLink(Request $request, int|string $id): JsonResponse
    {
        $data = $request->validate([
            'meta_link' => ['required', 'string', 'max:2048'],
        ]);

        $campaign = Campaign::query()->findOrFail((int) $id);
        $campaign->update(['meta_link' => $data['meta_link']]);
        $campaign->load(['user:id,name,email', 'adAccount', 'campaignType']);
        EmployeeCampaignPayloadService::loadAggregatesOnModel($campaign);

        return response()->json([
            'success' => true,
            'message' => 'Meta link set',
            'data' => EmployeeCampaignPayloadService::serialize($campaign),
        ]);
    }

    public function syncInsights(int|string $id, Request $request): JsonResponse
    {
        $campaign = Campaign::query()->with(['adAccount', 'user'])->findOrFail((int) $id);
        if ($campaign->meta_campaign_id) {
            try {
                app(MetaInsightsSyncService::class)->syncCampaign($campaign, $request->user());
            } catch (\Throwable $e) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
        } else {
            $campaign->update(['last_synced_at' => now()]);
        }
        $campaign->refresh();
        $campaign->load(['user:id,name,email', 'adAccount', 'campaignType']);
        EmployeeCampaignPayloadService::loadAggregatesOnModel($campaign);

        return response()->json([
            'success' => true,
            'message' => 'Insights synced',
            'data' => EmployeeCampaignPayloadService::serialize($campaign),
        ]);
    }

    public function destroy(Request $request, int|string $id): JsonResponse
    {
        if (! $request->user()->hasAnyRole(['admin', 'super_admin'])) {
            return response()->json([
                'success' => false,
                'message' => 'Only administrators can delete campaigns.',
            ], 403);
        }

        $campaign = Campaign::query()->findOrFail((int) $id);
        $campaign->update([
            'status' => 'cancelled',
            'rejection_reason' => $campaign->rejection_reason ?? 'Disabled by administrator',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Campaign disabled',
        ]);
    }
}
