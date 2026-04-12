<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CampaignType;
use Illuminate\Http\JsonResponse;

class CampaignTypeController extends Controller
{
    public function index(): JsonResponse
    {
        $types = CampaignType::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (CampaignType $t) => [
                'id' => $t->id,
                'name' => $t->name,
                'slug' => $t->slug,
                'display_name' => $t->display_name,
                'description' => $t->description,
                'metric_name' => $t->metric_name,
                'rate_per_dollar' => (float) $t->rate_per_dollar,
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data' => $types,
        ]);
    }
}
