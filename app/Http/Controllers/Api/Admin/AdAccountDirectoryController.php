<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdAccountDirectoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = AdAccount::query()->with(['user:id,name,email']);

        if ($request->filled('search')) {
            $s = $request->string('search');
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', '%'.$s.'%')
                    ->orWhere('meta_ad_account_id', 'like', '%'.$s.'%')
                    ->orWhereHas('user', function ($uq) use ($s) {
                        $uq->where('name', 'like', '%'.$s.'%')
                            ->orWhere('email', 'like', '%'.$s.'%');
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        $perPage = min(100, max(5, (int) $request->get('per_page', 30)));
        $paginator = $query->orderByDesc('created_at')->paginate($perPage);

        $data = collect($paginator->items())->map(fn (AdAccount $a) => [
            'id' => $a->id,
            'user_id' => $a->user_id,
            'customer_name' => $a->user?->name,
            'customer_email' => $a->user?->email,
            'meta_ad_account_id' => $a->meta_ad_account_id,
            'name' => $a->name,
            'currency' => $a->currency,
            'timezone' => $a->timezone,
            'platform' => $a->platform,
            'status' => $a->status,
            'created_at' => $a->created_at?->toIso8601String(),
        ])->values();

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

    public function show(Request $request, int|string $id): JsonResponse
    {
        $account = AdAccount::query()->with(['user:id,name,email'])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $account->id,
                'user_id' => $account->user_id,
                'customer_name' => $account->user?->name,
                'customer_email' => $account->user?->email,
                'meta_ad_account_id' => $account->meta_ad_account_id,
                'name' => $account->name,
                'currency' => $account->currency,
                'timezone' => $account->timezone,
                'platform' => $account->platform,
                'status' => $account->status,
                'page_url' => $account->page_url,
                'contact' => $account->contact,
                'created_at' => $account->created_at?->toIso8601String(),
                'access_token' => $account->access_token,
            ],
        ]);
    }

    public function update(Request $request, int|string $id): JsonResponse
    {
        $account = AdAccount::query()->findOrFail($id);

        $payload = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'currency' => ['nullable', 'string', 'max:3'],
            'status' => ['sometimes', 'string', 'in:active,inactive,revoked,pending_link'],
        ]);

        if (array_key_exists('currency', $payload) && $payload['currency'] !== null && $payload['currency'] !== '') {
            $payload['currency'] = strtoupper($payload['currency']);
        }

        $account->update($payload);
        $account->load(['user:id,name,email']);

        return response()->json([
            'success' => true,
            'message' => 'Ad account updated',
            'data' => [
                'id' => $account->id,
                'user_id' => $account->user_id,
                'customer_name' => $account->user?->name,
                'customer_email' => $account->user?->email,
                'meta_ad_account_id' => $account->meta_ad_account_id,
                'name' => $account->name,
                'currency' => $account->currency,
                'timezone' => $account->timezone,
                'platform' => $account->platform,
                'status' => $account->status,
                'page_url' => $account->page_url,
                'contact' => $account->contact,
                'created_at' => $account->created_at?->toIso8601String(),
            ],
        ]);
    }
}
