<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'platform' => ['nullable', 'string', 'max:20'],
            'fcm_token' => ['nullable', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json([
                'message' => 'These credentials do not match our records.',
            ], 401);
        }

        if ($user->status !== 'active') {
            return response()->json([
                'message' => 'Your account is not active.',
            ], 403);
        }

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
            'platform' => $data['platform'] ?? $user->platform,
            'fcm_token' => $data['fcm_token'] ?? $user->fcm_token,
        ])->save();

        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Logged in successfully',
            'data' => [
                'token' => $token,
                'user' => $this->userPayload($user),
            ],
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        if (! config('yalla.allow_customer_self_register', false)) {
            return response()->json([
                'success' => false,
                'message' => 'التسجيل الذاتي غير متاح. يُرجى تقديم طلب اشتراك من التطبيق أو التواصل مع الإدارة لإنشاء حسابكم.',
            ], 403);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', 'string', 'min:6'],
            'platform' => ['nullable', 'string', 'max:20'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'phone' => $data['phone'] ?? null,
            'status' => 'active',
            'platform' => $data['platform'] ?? null,
        ]);

        $user->assignRole('customer');

        Wallet::create([
            'user_id' => $user->id,
            'balance' => 0,
            'total_deposited' => 0,
            'total_spent' => 0,
            'currency' => 'USD',
        ]);

        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Account created successfully',
            'data' => [
                'token' => $token,
                'user' => $this->userPayload($user->fresh()),
            ],
        ], 201);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'user' => $this->userPayload($request->user()),
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();
        if ($token) {
            $token->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully',
        ]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', 'string', 'min:6'],
        ]);

        $user = $request->user();

        if (! Hash::check($data['current_password'], $user->password)) {
            return response()->json([
                'message' => 'Current password is incorrect.',
            ], 422);
        }

        $user->forceFill([
            'password' => $data['password'],
        ])->save();

        return response()->json([
            'success' => true,
            'message' => 'Password changed successfully',
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'language' => ['sometimes', 'string', 'in:en,ar'],
            'theme' => ['sometimes', 'in:light,dark'],
            'avatar' => ['nullable', 'file', 'image', 'max:4096'],
        ]);

        if ($request->hasFile('avatar')) {
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        $user->fill(array_intersect_key($data, array_flip(['name', 'phone', 'language', 'theme', 'avatar'])));
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully',
            'data' => [
                'user' => $this->userPayload($user->fresh()),
            ],
        ]);
    }

    public function updateFcmToken(Request $request): JsonResponse
    {
        $data = $request->validate([
            'fcm_token' => ['nullable', 'string'],
        ]);

        $request->user()->forceFill([
            'fcm_token' => $data['fcm_token'] ?? null,
        ])->save();

        return response()->json([
            'success' => true,
            'message' => 'FCM token updated',
        ]);
    }

    private function userPayload(User $user): array
    {
        $user->loadMissing('roles');

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'avatar' => $user->avatar,
            'status' => $user->status,
            'language' => $user->language,
            'theme' => $user->theme,
            'employee_type' => $user->employee_type,
            'role' => $user->roles->first()?->name ?? 'customer',
            'customer_tier' => $user->hasRole('customer') ? ($user->customer_tier ?? 'normal') : null,
        ];
    }
}
