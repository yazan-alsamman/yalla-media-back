<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\CampaignType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Settings updated',
            'data' => [],
        ]);
    }

    public function campaignTypes(): JsonResponse
    {
        $rows = CampaignType::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (CampaignType $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'display_name' => $c->display_name,
                'description' => $c->description,
                'metric_name' => $c->metric_name,
                'rate_per_dollar' => (float) $c->rate_per_dollar,
                'is_active' => (bool) $c->is_active,
                'sort_order' => (int) $c->sort_order,
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    public function updateCampaignType(Request $request, int|string $id): JsonResponse
    {
        $data = $request->validate([
            'display_name' => ['sometimes', 'string', 'max:255'],
            'rate_per_dollar' => ['sometimes', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $type = CampaignType::query()->findOrFail((int) $id);
        $type->update($data);
        $type->refresh();

        return response()->json([
            'success' => true,
            'message' => 'Campaign type updated',
            'data' => [
                'id' => $type->id,
                'name' => $type->name,
                'display_name' => $type->display_name,
                'rate_per_dollar' => (float) $type->rate_per_dollar,
                'is_active' => (bool) $type->is_active,
            ],
        ]);
    }
}
