<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\AdAccount;
use App\Models\Campaign;
use App\Models\Wallet;
use App\Models\CampaignInsight;
use App\Events\CampaignCreated;
use App\Services\CampaignPricing;
use App\Services\Meta\MetaInsightsSyncService;
use App\Services\TaskAutomationService;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CampaignController extends Controller
{
    /**
     * Map DB status values to mobile app filter keys.
     *
     * @return array<int, string>|null
     */
    private function mapFilterToDbStatuses(?string $filter): ?array
    {
        if ($filter === null || $filter === '' || strtolower($filter) === 'all') {
            return null;
        }

        $lower = strtolower($filter);
        $known = [
            'draft', 'pending_approval', 'pending_linking', 'approved', 'rejected',
            'active', 'paused', 'completed', 'cancelled',
        ];
        if (in_array($lower, $known, true)) {
            return [$lower];
        }

        return match ($lower) {
            'pending' => ['draft', 'pending_approval', 'pending_linking'],
            'active' => ['active'],
            'approved' => ['approved'],
            'rejected' => ['rejected'],
            'paused' => ['paused'],
            default => null,
        };
    }

    private function mapIncomingStatusToDb(string $status): string
    {
        $s = strtolower($status);

        return match ($s) {
            'pending', 'under_review' => 'pending_approval',
            default => $s,
        };
    }

    private function extractTargetingAndLink(?string $description): array
    {
        if ($description === null || $description === '') {
            return [null, null];
        }

        $decoded = json_decode($description, true);
        if (! is_array($decoded)) {
            return [null, null];
        }

        $targeting = $decoded['audience'] ?? null;
        $link = $decoded['content_url'] ?? null;

        return [$targeting, $link];
    }

    private function campaignDaysLeft(Campaign $c): ?int
    {
        $end = $c->end_date;
        if (! $end instanceof CarbonInterface) {
            return null;
        }
        $endDay = $end->copy()->startOfDay();
        $today = now()->startOfDay();
        if ($endDay->lt($today)) {
            return 0;
        }

        return (int) $today->diffInDays($endDay);
    }

    private function campaignToArray(Campaign $c): array
    {
        $platform = strtolower((string) ($c->adAccount?->platform ?? 'facebook'));
        if ($platform === '') {
            $platform = 'facebook';
        }

        $c->loadMissing('campaignType');

        $base = (float) ($c->budget ?? 0);
        $commission = $c->commission_amount !== null ? (float) $c->commission_amount : 0.0;
        $total = $c->total_amount !== null ? (float) $c->total_amount : $base;

        return [
            'id' => $c->id,
            'name' => $c->name,
            'status' => (string) $c->status,
            'createdAt' => $c->created_at?->toDateString(),
            'dailyBudget' => (float) ($c->daily_budget ?? 0),
            'budget' => $base,
            'commissionAmount' => $commission,
            'totalAmount' => $total,
            'totalSpending' => (float) ($c->amount_spent ?? 0),
            'daysLeft' => $this->campaignDaysLeft($c),
            'clicks' => (int) ($c->insights_sum_clicks ?? 0),
            'impressions' => (int) ($c->insights_sum_impressions ?? 0),
            'platform' => $platform,
            'meta_campaign_id' => $c->meta_campaign_id,
            'meta_link' => $c->meta_link,
            'campaign_type' => $c->campaignType ? [
                'id' => $c->campaignType->id,
                'name' => $c->campaignType->name,
                'display_name' => $c->campaignType->display_name ?? $c->campaignType->name,
            ] : null,
        ];
    }

    public function index(Request $request): JsonResponse
    {
        $filter = $request->query('status');
        $statuses = $this->mapFilterToDbStatuses(is_string($filter) ? $filter : null);

        $query = Campaign::query()
            ->where('user_id', $request->user()->id)
            ->with('adAccount')
            ->withSum('insights', 'clicks')
            ->withSum('insights', 'impressions')
            ->orderByDesc('created_at');

        if ($statuses !== null) {
            $query->whereIn('status', $statuses);
        }

        $data = $query->get()->map(fn (Campaign $c) => $this->campaignToArray($c))->values();

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $minDaily = CampaignPricing::minDailyBudget();

        $payload = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'campaign_type_id' => ['required', 'integer', 'exists:campaign_types,id'],
            'ad_account_id' => ['nullable', 'integer', 'exists:ad_accounts,id'],
            'description' => ['nullable', 'string'],
            'budget' => ['required', 'numeric', 'min:0.01'],
            'daily_budget' => ['required', 'numeric', 'min:'.$minDaily],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        if (! empty($payload['ad_account_id'])) {
            $owns = AdAccount::query()
                ->where('user_id', $request->user()->id)
                ->where('id', $payload['ad_account_id'])
                ->exists();
            if (! $owns) {
                throw ValidationException::withMessages([
                    'ad_account_id' => ['The selected ad account is invalid.'],
                ]);
            }
        }

        [$targeting, $metaLink] = $this->extractTargetingAndLink($payload['description'] ?? null);

        $daily = (float) $payload['daily_budget'];
        $budget = (float) $payload['budget'];
        if ($budget < $daily) {
            $budget = $daily;
        }

        $pricing = CampaignPricing::fromBaseBudget($budget);
        $user = $request->user();
        $user->loadMissing('roles');
        $isVvip = $user->customer_tier === 'vvip' && $user->hasRole('customer');
        if (! $isVvip) {
            $wallet = Wallet::query()->firstOrCreate(
                ['user_id' => $user->id],
                [
                    'balance' => 0,
                    'total_deposited' => 0,
                    'total_spent' => 0,
                    'currency' => 'USD',
                ]
            );
            if ((float) $wallet->balance < $pricing['commission']) {
                throw ValidationException::withMessages([
                    'budget' => ['الرصيد غير كافٍ لتغطية عمولة المنصة عند التفعيل: '.number_format($pricing['commission'], 2).' USD. الميزانية الإعلانية تُخصم يومياً أثناء تشغيل الحملة.'],
                ]);
            }
        }

        $start = $payload['start_date'] ?? now()->toDateString();
        $end = $payload['end_date'] ?? $start;

        $campaign = Campaign::create([
            'user_id' => $request->user()->id,
            'ad_account_id' => $payload['ad_account_id'] ?? null,
            'campaign_type_id' => $payload['campaign_type_id'],
            'name' => $payload['name'],
            'description' => $payload['description'] ?? null,
            'status' => 'pending_linking',
            'budget' => $pricing['base'],
            'commission_amount' => $pricing['commission'],
            'total_amount' => $pricing['total'],
            'daily_budget' => $daily > 0 ? $daily : null,
            'amount_spent' => 0,
            'start_date' => $start,
            'end_date' => $end,
            'targeting' => $targeting,
            'meta_link' => is_string($metaLink) ? $metaLink : null,
        ]);

        $campaign->load('adAccount');
        $campaign->loadSum('insights', 'clicks');
        $campaign->loadSum('insights', 'impressions');

        $campaign->load(['user', 'campaignType']);
        event(new CampaignCreated($campaign->id, (int) $request->user()->id));

        return response()->json([
            'success' => true,
            'message' => 'Campaign created',
            'data' => $this->campaignToArray($campaign),
        ], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $campaign = Campaign::query()
            ->where('user_id', $request->user()->id)
            ->with('adAccount')
            ->withSum('insights', 'clicks')
            ->withSum('insights', 'impressions')
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $this->campaignToArray($campaign),
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $campaign = Campaign::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        $minDaily = CampaignPricing::minDailyBudget();

        $payload = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'budget' => ['nullable', 'numeric', 'min:0'],
            'daily_budget' => ['nullable', 'numeric', 'min:'.$minDaily],
            'status' => ['sometimes', 'string', 'max:32'],
        ]);

        if (array_key_exists('status', $payload)) {
            $locked = ['pending_linking', 'pending_approval', 'active', 'rejected'];
            if (in_array((string) $campaign->status, $locked, true)) {
                throw ValidationException::withMessages([
                    'status' => ['Status is managed by staff workflows.'],
                ]);
            }
            $payload['status'] = $this->mapIncomingStatusToDb($payload['status']);
            $allowed = ['draft', 'pending_approval', 'approved', 'rejected', 'active', 'paused', 'completed', 'cancelled', 'pending_linking'];
            if (! in_array($payload['status'], $allowed, true)) {
                throw ValidationException::withMessages([
                    'status' => ['Invalid status.'],
                ]);
            }
        }

        if (array_key_exists('budget', $payload) && $payload['budget'] !== null) {
            $p = CampaignPricing::fromBaseBudget((float) $payload['budget']);
            $payload['budget'] = $p['base'];
            $payload['commission_amount'] = $p['commission'];
            $payload['total_amount'] = $p['total'];
        }

        $campaign->update($payload);
        $campaign->refresh();
        $campaign->load('adAccount');
        $campaign->loadSum('insights', 'clicks');
        $campaign->loadSum('insights', 'impressions');

        if ($campaign->status === 'pending_approval') {
            $campaign->load('user');
            TaskAutomationService::syncCampaignReviewTask($campaign);
        }

        return response()->json([
            'success' => true,
            'message' => 'Campaign updated',
            'data' => $this->campaignToArray($campaign),
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $campaign = Campaign::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        $locked = ['active', 'paused', 'completed', 'cancelled', 'rejected'];
        if (in_array((string) $campaign->status, $locked, true)) {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن إلغاء هذه الحملة من التطبيق في حالتها الحالية.',
            ], 422);
        }

        $campaign->update(['status' => 'cancelled']);

        return response()->json([
            'success' => true,
            'message' => 'تم إلغاء الحملة.',
            'data' => ['id' => $id],
        ]);
    }

    public function insights(Request $request, int $id): JsonResponse
    {
        $campaign = Campaign::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        $q = CampaignInsight::query()->where('campaign_id', $campaign->id);

        if ($request->filled('date_from')) {
            $q->whereDate('date', '>=', $request->date('date_from')->toDateString());
        }
        if ($request->filled('date_to')) {
            $q->whereDate('date', '<=', $request->date('date_to')->toDateString());
        }

        $clicks = (int) (clone $q)->sum('clicks');
        $impressions = (int) (clone $q)->sum('impressions');
        $spend = (float) (clone $q)->sum('spend');
        $reach = (int) (clone $q)->sum('reach');
        $conversions = (int) (clone $q)->sum('conversions');

        $ctr = $impressions > 0 ? round(100 * $clicks / $impressions, 4) : null;
        $cpc = $clicks > 0 ? round($spend / $clicks, 4) : null;
        $cpm = $impressions > 0 ? round(1000 * $spend / $impressions, 4) : null;

        $budget = (float) ($campaign->budget ?? 0);
        $amountSpent = (float) ($campaign->amount_spent ?? 0);
        $balanceRemaining = max(0, round($budget - $amountSpent, 2));

        $series = (clone $q)
            ->orderBy('date')
            ->limit(90)
            ->get()
            ->map(fn (CampaignInsight $r) => [
                'date' => $r->date?->toDateString(),
                'impressions' => (int) $r->impressions,
                'clicks' => (int) $r->clicks,
                'spend' => (float) $r->spend,
                'reach' => (int) $r->reach,
                'conversions' => (int) $r->conversions,
                'ctr' => $r->ctr !== null ? (float) $r->ctr : null,
                'cpc' => $r->cpc !== null ? (float) $r->cpc : null,
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'campaign_id' => $campaign->id,
                'clicks' => $clicks,
                'impressions' => $impressions,
                'spend' => $spend,
                'reach' => $reach,
                'conversions' => $conversions,
                'ctr' => $ctr,
                'cpc' => $cpc,
                'cpm' => $cpm,
                'balance_remaining' => $balanceRemaining,
                'budget' => $budget,
                'amount_spent_wallet' => $amountSpent,
                'meta_campaign_id' => $campaign->meta_campaign_id,
                'meta_ready' => (bool) ($campaign->meta_campaign_id && $campaign->ad_account_id),
                'last_synced_at' => $campaign->last_synced_at?->toIso8601String(),
                'series' => $series,
            ],
        ]);
    }

    /**
     * Pull latest campaign insights from Meta into campaign_insights (rate-limited per campaign).
     */
    public function syncInsightsFromMeta(Request $request, int $id, MetaInsightsSyncService $svc): JsonResponse
    {
        $campaign = Campaign::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        if ($campaign->last_synced_at && $campaign->last_synced_at->gt(now()->subSeconds(45))) {
            return response()->json([
                'success' => true,
                'message' => 'Recently synced; try again in a moment.',
                'data' => ['skipped' => true, 'last_synced_at' => $campaign->last_synced_at->toIso8601String()],
            ]);
        }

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
}
