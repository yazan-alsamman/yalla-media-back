<?php

namespace App\Http\Controllers\Api\Employee;

use App\Events\TaskCompleted;
use App\Http\Controllers\Api\Customer\NotificationController;
use App\Http\Controllers\Controller;
use App\Models\AdAccount;
use App\Models\Campaign;
use App\Models\AccountRequest;
use App\Models\SubscriptionRequest;
use App\Models\Task;
use App\Models\TopUpRequest;
use App\Models\User;
use App\Jobs\SendNotificationJob;
use App\Services\ActivityLogService;
use App\Services\TaskAutomationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    private function serializeCampaignNested(?Campaign $c): ?array
    {
        if (! $c) {
            return null;
        }
        $c->loadMissing(['user:id,name,email', 'adAccount', 'campaignType']);

        return [
            'id' => $c->id,
            'user_id' => $c->user_id,
            'customer_name' => $c->user?->name,
            'customer_email' => $c->user?->email,
            'ad_account_id' => $c->ad_account_id,
            'campaign_type_id' => $c->campaign_type_id,
            'campaign_type' => $c->campaignType ? [
                'id' => $c->campaignType->id,
                'name' => $c->campaignType->name,
                'display_name' => $c->campaignType->display_name ?? $c->campaignType->name,
            ] : null,
            'name' => $c->name,
            'description' => $c->description,
            'budget' => (float) $c->budget,
            'commission_amount' => $c->commission_amount !== null ? (float) $c->commission_amount : null,
            'total_amount' => $c->total_amount !== null ? (float) $c->total_amount : null,
            'daily_budget' => $c->daily_budget !== null ? (float) $c->daily_budget : null,
            'start_date' => $c->start_date?->toDateString(),
            'end_date' => $c->end_date?->toDateString(),
            'status' => $c->status,
            'meta_link' => $c->meta_link,
            'meta_campaign_id' => $c->meta_campaign_id,
            'reject_reason' => $c->rejection_reason,
            'created_at' => $c->created_at?->toIso8601String(),
            'updated_at' => $c->updated_at?->toIso8601String(),
        ];
    }

    private function serializeSubscriptionNested(?SubscriptionRequest $r): ?array
    {
        if (! $r) {
            return null;
        }

        return [
            'id' => $r->id,
            'name' => $r->name,
            'email' => $r->email,
            'phone' => $r->phone,
            'notes' => $r->notes,
            'status' => $r->status,
            'user_id' => $r->user_id,
            'reject_reason' => $r->reject_reason,
            'created_at' => $r->created_at?->toIso8601String(),
        ];
    }

    private function serializeAccountRequestNested(?AccountRequest $r): ?array
    {
        if (! $r) {
            return null;
        }

        return [
            'id' => $r->id,
            'full_name' => $r->full_name,
            'whatsapp' => $r->whatsapp,
            'status' => $r->status,
            'user_id' => $r->user_id,
            'reject_reason' => $r->reject_reason,
            'created_at' => $r->created_at?->toIso8601String(),
        ];
    }

    private function serializeAdAccountNested(?AdAccount $a): ?array
    {
        if (! $a) {
            return null;
        }

        return [
            'id' => $a->id,
            'name' => $a->name,
            'meta_ad_account_id' => $a->meta_ad_account_id,
            'platform' => $a->platform,
            'status' => $a->status,
        ];
    }

    private function serializeTopUpNested(?TopUpRequest $r): ?array
    {
        if (! $r) {
            return null;
        }
        $r->loadMissing(['user:id,name,email', 'topUpMethod:id,name']);

        return [
            'id' => $r->id,
            'user_id' => $r->user_id,
            'user_name' => $r->user?->name,
            'user_email' => $r->user?->email,
            'amount' => (float) $r->amount,
            'notes' => $r->notes,
            'payment_method' => $r->payment_method,
            'top_up_method_id' => $r->top_up_method_id,
            'payment_method_name' => $r->topUpMethod?->name,
            'proof_url' => $r->proof_path ? url('/api/accountant/top-up-requests/'.$r->id.'/proof') : null,
            'status' => $r->status,
            'reject_reason' => $r->reject_reason,
            'created_at' => $r->created_at?->toIso8601String(),
            'updated_at' => $r->updated_at?->toIso8601String(),
        ];
    }

    private function serialize(Task $t): array
    {
        $t->loadMissing([
            'assignee:id,name,email',
            'campaign',
            'adAccount',
            'creator',
            'topUpRequest',
            'subscriptionRequest',
            'accountRequest',
        ]);
        if ($t->creator) {
            $t->creator->loadMissing('roles');
        }

        $createdBySuperAdmin = $t->creator?->hasRole('super_admin') ?? false;

        return [
            'id' => $t->id,
            'title' => $t->title,
            'description' => $t->description,
            'type' => $t->type,
            'status' => $t->status,
            'priority' => $t->priority,
            'priority_source' => $t->priority_source,
            'assigned_to' => $t->assigned_to,
            'assignee_name' => $t->assignee?->name,
            'assignee_email' => $t->assignee?->email,
            'created_by' => $t->created_by,
            'creator_name' => $t->creator?->name,
            'created_by_super_admin' => $createdBySuperAdmin,
            'campaign_id' => $t->campaign_id,
            'ad_account_id' => $t->ad_account_id,
            'receipt_id' => $t->receipt_id,
            'transaction_id' => $t->transaction_id,
            'top_up_request_id' => $t->top_up_request_id,
            'subscription_request_id' => $t->subscription_request_id,
            'account_request_id' => $t->account_request_id,
            'workflow_instance_id' => $t->workflow_instance_id,
            'workflow_stage_id' => $t->workflow_stage_id,
            'notes' => $t->notes,
            'due_date' => $t->due_date?->toIso8601String(),
            'created_at' => $t->created_at?->toIso8601String(),
            'updated_at' => $t->updated_at?->toIso8601String(),
            'campaign' => $this->serializeCampaignNested($t->campaign),
            'ad_account' => $this->serializeAdAccountNested($t->adAccount),
            'top_up_request' => $this->serializeTopUpNested($t->topUpRequest),
            'subscription_request' => $this->serializeSubscriptionNested($t->subscriptionRequest),
            'account_request' => $this->serializeAccountRequestNested($t->accountRequest),
        ];
    }

    private function isSuperAdmin(User $user): bool
    {
        return $user->hasRole('super_admin');
    }

    private function isAdminClientScope(User $user): bool
    {
        return $user->hasRole('admin');
    }

    /**
     * Task `type` values this user may work with (matches dashboard staffConfig).
     *
     * @return list<string>|null null = no restriction beyond role visibility
     */
    private function taskTypesRestrictedToUser(User $user): ?array
    {
        if ($user->hasRole('accountant')) {
            return ['top_up_review', 'accounting'];
        }

        if ($user->hasRole('employee')) {
            $et = $user->employee_type;

            return match ($et) {
                'campaign_linking' => ['campaign_linking', 'ad_account_linking'],
                'campaign_uploading' => ['campaign_uploading'],
                'campaign_tracking' => ['campaign_tracking'],
                'accounting' => ['top_up_review', 'accounting'],
                default => null,
            };
        }

        return null;
    }

    private function tasksVisibleToUserQuery(User $user): Builder
    {
        $query = Task::query();

        if ($this->isSuperAdmin($user)) {
            return $query;
        }

        if ($this->isAdminClientScope($user)) {
            return $query->whereIn('type', ['subscription_intake', 'account_provisioning', 'account_request_review']);
        }

        if ($user->hasAnyRole(['employee', 'accountant'])) {
            $query->where(function ($q) use ($user): void {
                $q->whereNull('assigned_to')
                    ->orWhere('assigned_to', $user->id);
            });
        } else {
            $query->where('assigned_to', $user->id);
        }

        $types = $this->taskTypesRestrictedToUser($user);
        if ($types !== null) {
            $query->whereIn('type', $types);
        }

        return $query;
    }

    private function userCanViewTaskDetails(User $viewer, Task $task): bool
    {
        if ($this->isSuperAdmin($viewer)) {
            return true;
        }

        if ($this->isAdminClientScope($viewer)) {
            return in_array($task->type, ['subscription_intake', 'account_provisioning', 'account_request_review'], true);
        }

        if ($viewer->hasAnyRole(['employee', 'accountant'])) {
            $assigned = $task->assigned_to;
            $inPool = $assigned === null;
            $isMine = (int) $assigned === (int) $viewer->id;
            if (! $inPool && ! $isMine) {
                return false;
            }
        } elseif ((int) $task->assigned_to !== (int) $viewer->id) {
            return false;
        }

        $types = $this->taskTypesRestrictedToUser($viewer);
        if ($types !== null && ! in_array($task->type, $types, true)) {
            return false;
        }

        return true;
    }

    private function assertCanActOnTask(Request $request, Task $task): void
    {
        $user = $request->user();
        if ($this->isSuperAdmin($user)) {
            return;
        }
        if ($this->isAdminClientScope($user)) {
            if (! in_array($task->type, ['subscription_intake', 'account_provisioning', 'account_request_review'], true)) {
                abort(403, 'ليست لديك صلاحية لهذه المهمة.');
            }

            return;
        }
        if ((int) $task->assigned_to !== (int) $user->id) {
            abort(403, 'This task is assigned to another team member.');
        }
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = $this->tasksVisibleToUserQuery($user)->with([
            'assignee:id,name,email',
            'campaign',
            'adAccount',
            'topUpRequest',
            'subscriptionRequest',
            'creator.roles',
        ]);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }
        if ($request->filled('assigned_to') && $this->isSuperAdmin($user)) {
            $query->where('assigned_to', $request->integer('assigned_to'));
        }

        $perPage = min(50, max(5, (int) $request->get('per_page', 20)));
        $page = max(1, (int) $request->get('page', 1));
        $paginator = $query->orderByDesc('created_at')->paginate($perPage, ['*'], 'page', $page);

        $data = collect($paginator->items())->map(fn (Task $t) => $this->serialize($t))->values();

        return response()->json([
            'success' => true,
            'data' => $data,
            'meta' => [
                'page' => $paginator->currentPage(),
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    public function myTasks(Request $request): JsonResponse
    {
        if ($request->user()->hasRole('super_admin')) {
            return response()->json([
                'success' => true,
                'data' => [],
            ]);
        }

        $items = Task::query()
            ->where('assigned_to', $request->user()->id)
            ->whereIn('status', ['pending', 'in_progress'])
            ->with(['assignee:id,name,email', 'campaign', 'adAccount', 'topUpRequest', 'subscriptionRequest'])
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END")
            ->orderBy('created_at')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $items->map(fn (Task $t) => $this->serialize($t))->values(),
        ]);
    }

    public function stats(Request $request): JsonResponse
    {
        $base = $this->tasksVisibleToUserQuery($request->user());

        $pending = (clone $base)->where('status', 'pending')->count();
        $inProgress = (clone $base)->where('status', 'in_progress')->count();
        $completed = (clone $base)->where('status', 'completed')->count();

        return response()->json([
            'success' => true,
            'data' => [
                'pending' => $pending,
                'in_progress' => $inProgress,
                'completed' => $completed,
                'open' => $pending + $inProgress,
            ],
        ]);
    }

    public function show(Request $request, int|string $id): JsonResponse
    {
        $task = Task::query()
            ->with(['assignee:id,name,email', 'campaign', 'adAccount', 'creator:id,name', 'topUpRequest', 'subscriptionRequest'])
            ->findOrFail((int) $id);

        if (! $this->userCanViewTaskDetails($request->user(), $task)) {
            abort(403, 'You cannot view this task.');
        }

        return response()->json([
            'success' => true,
            'data' => $this->serialize($task),
        ]);
    }

    public function start(Request $request, int|string $id): JsonResponse
    {
        $task = Task::query()->findOrFail((int) $id);
        $this->assertCanActOnTask($request, $task);

        $task->update([
            'status' => 'in_progress',
            'assigned_to' => $task->assigned_to ?? $request->user()->id,
            'started_at' => now(),
        ]);

        $task->refresh();
        $task->load(['assignee:id,name,email', 'campaign', 'adAccount', 'topUpRequest']);

        return response()->json([
            'success' => true,
            'message' => 'Task started',
            'data' => $this->serialize($task),
        ]);
    }

    public function complete(Request $request, int|string $id): JsonResponse
    {
        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $task = Task::query()->findOrFail((int) $id);
        $this->assertCanActOnTask($request, $task);

        if ($task->type === 'account_provisioning') {
            $sr = $task->subscription_request_id
                ? SubscriptionRequest::query()->find($task->subscription_request_id)
                : null;
            if (! $sr || ! $sr->user_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'يجب ربط طلب الاشتراك بحساب عميل قبل إتمام هذه المهمة.',
                ], 422);
            }
        }

        $task->update([
            'status' => 'completed',
            'notes' => $data['notes'] ?? $task->notes,
            'completed_at' => now(),
        ]);

        event(new TaskCompleted((int) $task->id, (int) $request->user()->id));

        if ($task->type === 'ad_account_linking' && $task->ad_account_id) {
            $acc = AdAccount::query()->find($task->ad_account_id);
            if ($acc && $acc->status === 'pending_link') {
                $acc->update(['status' => 'active']);
                SendNotificationJob::dispatch(
                    (int) $acc->user_id,
                    'ad_account',
                    'Ad account is active',
                    'Your ad account "'.$acc->name.'" is linked and ready to use for campaigns.'
                );
            }
        }

        $task->refresh();
        $task->load(['assignee:id,name,email', 'campaign', 'adAccount', 'topUpRequest']);

        return response()->json([
            'success' => true,
            'message' => 'Task completed',
            'data' => $this->serialize($task),
        ]);
    }

    public function escalate(Request $request, int|string $id): JsonResponse
    {
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $user = $request->user();
        if (! $user->hasAnyRole(['employee', 'accountant'])) {
            abort(403, 'Only team members can escalate tasks.');
        }

        $task = Task::query()->findOrFail((int) $id);
        if ((int) $task->assigned_to !== (int) $user->id) {
            abort(403, 'You can only escalate tasks assigned to you.');
        }

        $admin = TaskAutomationService::firstAdminUser();
        if (! $admin) {
            return response()->json([
                'success' => false,
                'message' => 'No administrator is available to receive escalations.',
            ], 422);
        }

        $suffix = "\n\n— Escalated by {$user->name}".($data['note'] ? ': '.$data['note'] : '');
        $task->update([
            'assigned_to' => $admin->id,
            'priority' => 'high',
            'description' => trim((string) ($task->description ?? '').$suffix),
        ]);

        $task->refresh();
        $task->load(['assignee:id,name,email', 'campaign', 'topUpRequest']);

        NotificationController::notifyUser(
            $admin->id,
            'task_escalated',
            'Task escalated to you',
            $task->title
        );

        return response()->json([
            'success' => true,
            'message' => 'Task escalated to admin',
            'data' => $this->serialize($task),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        if ($request->user()->hasRole('admin') && ! $request->user()->hasRole('super_admin')) {
            abort(403, 'إنشاء المهام اليدوية متاح للمشرف العام فقط.');
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'type' => ['required', Rule::in([
                'campaign_linking', 'campaign_uploading', 'campaign_tracking', 'top_up_review', 'accounting',
                'subscription_intake', 'account_provisioning', 'ad_account_linking',
            ])],
            'priority' => ['nullable', Rule::in(['low', 'medium', 'high', 'urgent'])],
            'campaign_id' => ['nullable', 'integer', 'exists:campaigns,id'],
            'ad_account_id' => ['nullable', 'integer', 'exists:ad_accounts,id'],
            'receipt_id' => ['nullable', 'integer', 'exists:receipts,id'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        if ($data['type'] === 'ad_account_linking' && empty($data['ad_account_id'])) {
            return response()->json([
                'success' => false,
                'message' => 'ad_account_id is required for ad account linking tasks.',
            ], 422);
        }

        $task = Task::create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'type' => $data['type'],
            'status' => 'pending',
            'priority' => $data['priority'] ?? 'medium',
            'campaign_id' => $data['campaign_id'] ?? null,
            'ad_account_id' => $data['ad_account_id'] ?? null,
            'receipt_id' => $data['receipt_id'] ?? null,
            'assigned_to' => $data['assigned_to'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        $task->load(['assignee:id,name,email', 'campaign', 'adAccount', 'topUpRequest']);

        if ($task->assigned_to) {
            $assignee = User::query()->find($task->assigned_to);
            if ($assignee) {
                TaskAutomationService::notifyTaskAssigned($task, $assignee);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Task created',
            'data' => $this->serialize($task),
        ], 201);
    }

    public function reassign(Request $request, int|string $id): JsonResponse
    {
        $data = $request->validate([
            'assigned_to' => ['required', 'integer', 'exists:users,id'],
        ]);

        $task = Task::query()->findOrFail((int) $id);
        $task->update(['assigned_to' => $data['assigned_to']]);
        $task->load(['assignee:id,name,email', 'campaign', 'topUpRequest']);

        $assignee = User::query()->find($data['assigned_to']);
        if ($assignee) {
            TaskAutomationService::notifyTaskAssigned($task, $assignee);
        }

        return response()->json([
            'success' => true,
            'message' => 'Task reassigned',
            'data' => $this->serialize($task),
        ]);
    }

    public function cancel(int|string $id): JsonResponse
    {
        $task = Task::query()->findOrFail((int) $id);
        $task->update(['status' => 'cancelled']);
        $task->load(['assignee:id,name,email', 'campaign', 'topUpRequest']);

        return response()->json([
            'success' => true,
            'message' => 'Task cancelled',
            'data' => $this->serialize($task),
        ]);
    }

    public function updatePriority(Request $request, int|string $id): JsonResponse
    {
        $data = $request->validate([
            'priority' => ['required', Rule::in(['low', 'medium', 'high', 'urgent'])],
        ]);

        $task = Task::query()->findOrFail((int) $id);
        $task->update([
            'priority' => $data['priority'],
            'priority_source' => 'manual',
            'priority_set_by' => $request->user()->id,
            'priority_locked_at' => now(),
        ]);

        ActivityLogService::log(
            (int) $request->user()->id,
            'task.priority_override',
            Task::class,
            (int) $task->id,
            ['priority' => $data['priority']],
            $request->ip()
        );

        $task->load(['assignee:id,name,email', 'campaign', 'topUpRequest', 'subscriptionRequest']);

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث أولوية المهمة.',
            'data' => $this->serialize($task),
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function parseDescriptionJson(string $raw): ?array
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }
        $pos = strpos($raw, '{');
        $slice = $pos !== false ? substr($raw, $pos) : $raw;
        $decoded = json_decode($slice, true);

        return is_array($decoded) ? $decoded : null;
    }

    private function resolveProvisioningEmail(Task $task): ?string
    {
        $blob = $this->parseDescriptionJson((string) ($task->description ?? ''));
        if (is_array($blob) && ! empty($blob['email'])) {
            return (string) $blob['email'];
        }
        $task->loadMissing('subscriptionRequest');
        $sr = $task->subscriptionRequest;
        if ($sr && $sr->email) {
            return (string) $sr->email;
        }
        if ($sr && $sr->user_id) {
            return User::query()->whereKey($sr->user_id)->value('email');
        }

        return null;
    }

    public function notifyPasswordChange(Request $request, int|string $id): JsonResponse
    {
        $task = Task::query()->findOrFail((int) $id);
        if ($task->type !== 'account_provisioning') {
            return response()->json([
                'success' => false,
                'message' => 'هذه الميزة متاحة لمهام إنشاء الحساب فقط.',
            ], 422);
        }
        if (! $this->userCanViewTaskDetails($request->user(), $task)) {
            abort(403, 'You cannot view this task.');
        }

        $email = $this->resolveProvisioningEmail($task);
        if ($email === null || $email === '') {
            return response()->json([
                'success' => false,
                'message' => 'لم يتم العثور على بريد للعميل في المهمة.',
            ], 422);
        }

        $status = Password::broker()->sendResetLink(['email' => $email]);

        if ($status !== Password::RESET_LINK_SENT) {
            return response()->json([
                'success' => false,
                'message' => is_string($status) ? __($status) : 'تعذّر إرسال الرابط.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'تم إرسال رابط إعادة تعيين كلمة المرور إلى البريد.',
        ]);
    }
}
