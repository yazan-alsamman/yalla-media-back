<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    /** Roles that can be assigned when creating users (never super_admin — use DB/seeds only). */
    private const CREATABLE_ROLES = ['admin', 'employee', 'accountant', 'customer'];

    private const ASSIGNABLE_ROLES = ['super_admin', 'admin', 'employee', 'accountant', 'customer'];

    private const EMPLOYEE_TYPES = ['campaign_linking', 'campaign_uploading', 'campaign_tracking', 'accounting'];

    /** Roles an org admin (non–super_admin) may create or assign. */
    private const ADMIN_MANAGED_ROLES = ['employee', 'accountant', 'customer'];

    public function index(Request $request): JsonResponse
    {
        $auth = $request->user();
        $query = User::query()->with(['roles', 'wallet']);

        $segment = $request->filled('segment') ? $request->string('segment') : null;

        $guard = config('auth.defaults.guard', 'web');
        if ($auth->hasRole('admin') && ! $auth->hasRole('super_admin')) {
            // Admins manage customers and team (employees/accountants), not other admins or super admins.
            $query->whereDoesntHave('roles', function ($q) use ($guard) {
                $q->whereIn('name', ['super_admin', 'admin'])->where('guard_name', $guard);
            });
        }

        if ($segment === 'customers') {
            $query->role('customer');
        } elseif ($segment === 'team') {
            // Staff only: at least one team role on the same guard, and never the customer role.
            $staffRoles = ['super_admin', 'admin', 'employee', 'accountant'];
            $guard = config('auth.defaults.guard', 'web');
            $query->whereHas('roles', function ($q) use ($staffRoles, $guard) {
                $q->whereIn('name', $staffRoles)->where('guard_name', $guard);
            })->whereDoesntHave('roles', function ($q) use ($guard) {
                $q->where('name', 'customer')->where('guard_name', $guard);
            });
        }

        if ($request->filled('role')) {
            $roleFilter = $request->string('role');
            if ($segment === 'customers') {
                if ($roleFilter === 'customer') {
                    // already scoped to customers
                }
                // non-customer role filters are ignored in this segment
            } elseif ($segment === 'team') {
                if ($roleFilter !== 'customer') {
                    $query->role($roleFilter);
                }
            } else {
                $query->role($roleFilter);
            }
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        $perPage = min(100, max(5, (int) $request->get('per_page', 20)));
        $paginator = $query->orderByDesc('created_at')->paginate($perPage);

        $data = collect($paginator->items())->map(fn (User $user) => $this->serializeUser($user))->values();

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

    public function store(Request $request): JsonResponse
    {
        $auth = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', 'string', Rule::in(self::CREATABLE_ROLES)],
            'status' => ['nullable', 'string', Rule::in(['active', 'inactive', 'suspended'])],
            'employee_type' => [
                'nullable',
                'string',
                Rule::in(self::EMPLOYEE_TYPES),
            ],
            'customer_tier' => ['nullable', 'string', Rule::in(['normal', 'vip', 'vvip'])],
        ]);

        if ($data['role'] === 'employee' && empty($data['employee_type'])) {
            return response()->json([
                'success' => false,
                'message' => 'يجب اختيار نوع الموظف لحسابات فريق الربط والتتبع.',
            ], 422);
        }

        if ($auth->hasRole('admin') && ! $auth->hasRole('super_admin')) {
            if (! in_array($data['role'], self::ADMIN_MANAGED_ROLES, true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'يمكن للمشرف إنشاء حسابات العملاء أو فريق العمل (موظف / محاسب) فقط.',
                ], 403);
            }
        }

        if ($data['role'] === 'super_admin') {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن إنشاء حساب مشرف عام من الواجهة. يُدار من قاعدة البيانات فقط.',
            ], 422);
        }

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'phone' => $data['phone'] ?? null,
            'status' => $data['status'] ?? 'active',
            'employee_type' => $data['employee_type'] ?? null,
            'customer_tier' => $data['role'] === 'customer' ? ($data['customer_tier'] ?? 'normal') : null,
        ]);

        $user->assignRole($data['role']);

        Wallet::firstOrCreate(
            ['user_id' => $user->id],
            [
                'balance' => 0,
                'total_deposited' => 0,
                'total_spent' => 0,
                'currency' => 'USD',
            ]
        );

        $user->load(['roles', 'wallet']);

        return response()->json([
            'success' => true,
            'message' => 'User created',
            'data' => $this->serializeUser($user),
        ], 201);
    }

    public function show(Request $request, int|string $id): JsonResponse
    {
        $user = User::query()->with(['roles', 'wallet'])->findOrFail($id);
        $auth = $request->user();
        if ($auth->hasRole('admin') && ! $auth->hasRole('super_admin')) {
            if ($user->hasRole('super_admin') || $user->hasRole('admin')) {
                abort(403, 'غير مصرح بعرض هذا المستخدم.');
            }
        }

        return response()->json([
            'success' => true,
            'data' => $this->serializeUser($user),
        ]);
    }

    public function update(Request $request, int|string $id): JsonResponse
    {
        $auth = $request->user();
        $user = User::query()->with('roles')->findOrFail($id);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'status' => ['sometimes', 'string', Rule::in(['active', 'inactive', 'suspended'])],
            'role' => ['sometimes', 'string', Rule::in(self::ASSIGNABLE_ROLES)],
            'employee_type' => ['nullable', 'string', Rule::in(self::EMPLOYEE_TYPES)],
            'password' => ['sometimes', 'string', 'min:6'],
            'customer_tier' => ['nullable', 'string', Rule::in(['normal', 'vip', 'vvip'])],
        ]);

        $targetRole = $user->roles->first()?->name;
        $nextRole = $data['role'] ?? $targetRole;

        if ($auth->hasRole('admin') && ! $auth->hasRole('super_admin')) {
            if ($user->hasRole('super_admin') || $user->hasRole('admin')) {
                abort(403, 'غير مصرح بتعديل هذا المستخدم.');
            }
            if (isset($data['role']) && ! in_array($data['role'], self::ADMIN_MANAGED_ROLES, true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'لا يمكن تعيين هذا الدور من حساب المشرف.',
                ], 403);
            }
        }

        if ($nextRole === 'employee') {
            $effectiveType = array_key_exists('employee_type', $data)
                ? $data['employee_type']
                : $user->employee_type;
            if ($effectiveType === null || $effectiveType === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'يجب اختيار نوع الموظف لحساب موظف.',
                ], 422);
            }
        }

        if (isset($data['role'])) {
            if ($data['role'] === 'super_admin' && ! $user->hasRole('super_admin')) {
                return response()->json([
                    'success' => false,
                    'message' => 'لا يمكن ترقية مستخدم إلى مشرف عام من الواجهة.',
                ], 422);
            }
            if ($user->id === $auth->id && $data['role'] !== $user->roles->first()?->name) {
                return response()->json([
                    'success' => false,
                    'message' => 'You cannot change your own role.',
                ], 403);
            }
        }

        if (isset($data['password'])) {
            $user->password = $data['password'];
        }

        if ($nextRole !== 'employee') {
            unset($data['employee_type']);
        }

        $user->fill(collect($data)->except(['password', 'role', 'customer_tier'])->all());
        if (array_key_exists('customer_tier', $data) && $user->hasRole('customer')) {
            $user->customer_tier = $data['customer_tier'] ?? 'normal';
        }
        $user->save();

        if (isset($data['role'])) {
            $user->syncRoles([$data['role']]);
        }

        $user->load('roles');
        if (! $user->hasRole('employee') && $user->employee_type !== null) {
            $user->employee_type = null;
            $user->save();
        }

        if ($user->hasRole('customer')) {
            Wallet::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'balance' => 0,
                    'total_deposited' => 0,
                    'total_spent' => 0,
                    'currency' => 'USD',
                ]
            );
        }

        $user->load(['roles', 'wallet']);

        return response()->json([
            'success' => true,
            'message' => 'User updated',
            'data' => $this->serializeUser($user->fresh(['roles', 'wallet'])),
        ]);
    }

    public function destroy(Request $request, int|string $id): JsonResponse
    {
        $auth = $request->user();
        $user = User::query()->findOrFail($id);

        if ($auth->hasRole('admin') && ! $auth->hasRole('super_admin')) {
            if ($user->hasRole('super_admin') || $user->hasRole('admin')) {
                abort(403, 'غير مصرح بحذف هذا المستخدم.');
            }
        }

        if ($user->id === $auth->id) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot delete your own account.',
            ], 422);
        }

        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'User deleted',
        ]);
    }

    private function serializeUser(User $user): array
    {
        $user->loadMissing(['roles', 'wallet']);

        $roleName = $user->roles->first()?->name ?? 'customer';

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $roleName,
            'status' => $user->status,
            'employee_type' => $user->employee_type,
            'customer_tier' => $user->hasRole('customer') ? ($user->customer_tier ?? 'normal') : null,
            'balance' => $user->wallet ? (float) $user->wallet->balance : 0.0,
            'last_login_at' => $user->last_login_at?->toIso8601String(),
            'created_at' => $user->created_at->toIso8601String(),
        ];
    }
}
