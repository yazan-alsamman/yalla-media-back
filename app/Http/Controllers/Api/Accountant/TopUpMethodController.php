<?php

namespace App\Http\Controllers\Api\Accountant;

use App\Http\Controllers\Controller;
use App\Models\TopUpMethod;
use App\Models\TopUpRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TopUpMethodController extends Controller
{
    private function serialize(TopUpMethod $m): array
    {
        return [
            'id' => $m->id,
            'code' => $m->code,
            'name' => $m->name,
            'description' => $m->description,
            'instructions' => $m->instructions,
            'transfer_hint' => $m->transfer_hint,
            'requires_proof' => (bool) $m->requires_proof,
            'sort_order' => (int) $m->sort_order,
            'is_active' => (bool) $m->is_active,
            'created_at' => $m->created_at?->toIso8601String(),
            'updated_at' => $m->updated_at?->toIso8601String(),
        ];
    }

    public function index(): JsonResponse
    {
        $rows = TopUpMethod::query()->orderBy('sort_order')->orderBy('id')->get();

        return response()->json([
            'success' => true,
            'data' => $rows->map(fn (TopUpMethod $m) => $this->serialize($m))->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:64', 'regex:/^[a-z0-9_\-]+$/', Rule::unique('top_up_methods', 'code')],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'transfer_hint' => ['nullable', 'string', 'max:500'],
            'requires_proof' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $m = TopUpMethod::query()->create([
            'code' => $data['code'],
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'instructions' => $data['instructions'] ?? null,
            'transfer_hint' => $data['transfer_hint'] ?? null,
            'requires_proof' => $request->boolean('requires_proof', true),
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->serialize($m),
        ], 201);
    }

    public function update(Request $request, int|string $id): JsonResponse
    {
        $m = TopUpMethod::query()->findOrFail((int) $id);

        $data = $request->validate([
            'code' => ['sometimes', 'required', 'string', 'max:64', 'regex:/^[a-z0-9_\-]+$/', Rule::unique('top_up_methods', 'code')->ignore($m->id)],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'transfer_hint' => ['nullable', 'string', 'max:500'],
            'requires_proof' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('code', $data)) {
            $m->code = $data['code'];
        }
        if (array_key_exists('name', $data)) {
            $m->name = $data['name'];
        }
        if (array_key_exists('description', $data)) {
            $m->description = $data['description'];
        }
        if (array_key_exists('instructions', $data)) {
            $m->instructions = $data['instructions'];
        }
        if (array_key_exists('transfer_hint', $data)) {
            $m->transfer_hint = $data['transfer_hint'];
        }
        if ($request->has('requires_proof')) {
            $m->requires_proof = $request->boolean('requires_proof');
        }
        if (array_key_exists('sort_order', $data)) {
            $m->sort_order = (int) $data['sort_order'];
        }
        if ($request->has('is_active')) {
            $m->is_active = $request->boolean('is_active');
        }

        $m->save();

        return response()->json([
            'success' => true,
            'data' => $this->serialize($m->fresh()),
        ]);
    }

    public function destroy(int|string $id): JsonResponse
    {
        $m = TopUpMethod::query()->findOrFail((int) $id);

        if (TopUpRequest::query()->where('top_up_method_id', $m->id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن الحذف: الطريقة مرتبطة بطلبات شحن. عطّلها بدلًا من ذلك.',
            ], 422);
        }

        $m->delete();

        return response()->json([
            'success' => true,
            'message' => 'Deleted',
        ]);
    }
}
