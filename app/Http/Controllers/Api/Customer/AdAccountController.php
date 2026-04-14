<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\AdAccount;
use App\Services\TaskAutomationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdAccountController extends Controller
{
    private function accountToArray(AdAccount $a): array
    {
        return [
            'id' => $a->id,
            'meta_ad_account_id' => $a->meta_ad_account_id,
            'name' => $a->name,
            'platform' => $a->platform ?? 'facebook',
            'status' => $a->status,
            'currency' => $a->currency,
            'timezone' => $a->timezone,
            'page_url' => $a->page_url,
            'contact' => $a->contact,
        ];
    }

    public function index(Request $request): JsonResponse
    {
        $rows = AdAccount::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (AdAccount $a) => $this->accountToArray($a))
            ->values();

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'meta_ad_account_id' => [
                'required',
                'string',
                'max:255',
                Rule::unique('ad_accounts', 'meta_ad_account_id'),
            ],
            'name' => ['required', 'string', 'max:255'],
            'access_token' => ['nullable', 'string'],
            'currency' => ['nullable', 'string', 'max:3'],
            'timezone' => ['nullable', 'string', 'max:64'],
            'platform' => ['nullable', 'string', 'max:32'],
            'page_url' => ['nullable', 'string', 'max:2048'],
            'contact' => ['nullable', 'string', 'max:255'],
        ]);

        $account = AdAccount::create([
            'user_id' => $request->user()->id,
            'meta_ad_account_id' => $payload['meta_ad_account_id'],
            'name' => $payload['name'],
            'platform' => $payload['platform'] ?? null,
            'page_url' => $payload['page_url'] ?? null,
            'contact' => $payload['contact'] ?? null,
            'currency' => strtoupper($payload['currency'] ?? 'USD'),
            'timezone' => $payload['timezone'] ?? null,
            'access_token' => $payload['access_token'] ?? null,
            'status' => 'pending_link',
        ]);

        TaskAutomationService::syncAdAccountLinkingTask($account);

        return response()->json([
            'success' => true,
            'message' => 'Ad account created',
            'data' => $this->accountToArray($account),
        ], 201);
    }

    public function show(Request $request, int|string $id): JsonResponse
    {
        $account = AdAccount::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $this->accountToArray($account),
        ]);
    }

    public function update(Request $request, int|string $id): JsonResponse
    {
        $account = AdAccount::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        $statusRule = $account->status === 'pending_link'
            ? ['sometimes', 'string', 'in:inactive,revoked,pending_link']
            : ['sometimes', 'string', 'in:active,inactive,revoked'];

        $payload = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'currency' => ['nullable', 'string', 'max:3'],
            'timezone' => ['nullable', 'string', 'max:64'],
            'platform' => ['nullable', 'string', 'max:32'],
            'page_url' => ['nullable', 'string', 'max:2048'],
            'contact' => ['nullable', 'string', 'max:255'],
            'access_token' => ['nullable', 'string'],
            'status' => $statusRule,
        ]);

        if (array_key_exists('access_token', $payload) && $payload['access_token'] === '') {
            unset($payload['access_token']);
        }

        $account->update($payload);

        return response()->json([
            'success' => true,
            'message' => 'Ad account updated',
            'data' => $this->accountToArray($account->refresh()),
        ]);
    }

    public function destroy(Request $request, int|string $id): JsonResponse
    {
        $account = AdAccount::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        $account->update(['status' => 'inactive']);

        return response()->json([
            'success' => true,
            'message' => 'Ad account disabled',
            'data' => ['id' => (int) $id],
        ]);
    }

    public function refreshToken(Request $request, int|string $id): JsonResponse
    {
        $account = AdAccount::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        $payload = $request->validate([
            'access_token' => ['required', 'string'],
        ]);

        $account->update([
            'access_token' => $payload['access_token'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Token refreshed',
            'data' => ['id' => $account->id],
        ]);
    }

    public function sync(Request $request, int|string $id): JsonResponse
    {
        $account = AdAccount::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        $account->update([
            'last_synced_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Sync started',
            'data' => ['id' => $account->id],
        ]);
    }
}
