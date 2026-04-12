<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private function buildWidgetPayload(): array
    {
        $roleNames = ['customer', 'employee', 'admin', 'super_admin', 'accountant'];
        $roleDistribution = [];
        foreach ($roleNames as $roleName) {
            $roleDistribution[] = [
                'role' => $roleName,
                'label' => $roleName,
                'count' => User::query()->role($roleName)->count(),
            ];
        }

        $customerIds = User::query()->role('customer')->pluck('id');
        $totalCustomerBalance = (float) Wallet::query()->whereIn('user_id', $customerIds)->sum('balance');

        $pendingCredit = (float) Transaction::query()
            ->where('type', 'deposit')
            ->where('status', 'pending')
            ->sum('amount');

        $dormantCustomers = User::query()
            ->role('customer')
            ->where(function ($q) {
                $q->whereNull('last_login_at')
                    ->orWhere('last_login_at', '<', now()->subDays(14));
            })
            ->count();

        $zeroBalanceCustomers = User::query()
            ->role('customer')
            ->where(function ($q) {
                $q->whereDoesntHave('wallet')
                    ->orWhereHas('wallet', function ($w) {
                        $w->where('balance', '<=', 0);
                    });
            })
            ->count();

        $customerCount = User::query()->role('customer')->count();
        $teamCount = User::query()->whereDoesntHave('roles', fn ($q) => $q->where('name', 'customer'))->count();

        $monthSpend = (float) Transaction::query()
            ->where('created_at', '>=', now()->startOfMonth())
            ->whereIn('type', ['withdrawal', 'campaign_spend'])
            ->where('status', 'completed')
            ->sum('amount');

        $bars = [
            ['name' => 'Customer balances', 'value' => round($totalCustomerBalance, 2)],
            ['name' => 'Pending credits', 'value' => round($pendingCredit, 2)],
            ['name' => 'Spend (MTD)', 'value' => round($monthSpend, 2)],
        ];

        return [
            'role_distribution' => $roleDistribution,
            'user_pie' => [
                ['name' => 'Customers', 'value' => max(0, $customerCount), 'fill' => '#7c3aed'],
                ['name' => 'Team', 'value' => max(0, $teamCount), 'fill' => '#c084fc'],
            ],
            'balance_bars' => $bars,
            'kpis' => [
                'total_customer_balance' => round($totalCustomerBalance, 2),
                'pending_credit' => round($pendingCredit, 2),
                'dormant_customers' => $dormantCustomers,
                'zero_balance_customers' => $zeroBalanceCustomers,
                'month_spend' => round($monthSpend, 2),
            ],
        ];
    }

    public function widgets(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->buildWidgetPayload(),
        ]);
    }

    public function financial(): JsonResponse
    {
        return $this->widgets();
    }

    public function campaigns(): JsonResponse
    {
        $byStatus = Campaign::query()
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->all();

        return response()->json([
            'success' => true,
            'data' => [
                'total' => Campaign::query()->count(),
                'by_status' => $byStatus,
            ],
        ]);
    }

    public function customers(): JsonResponse
    {
        $rows = User::query()
            ->role('customer')
            ->with('wallet')
            ->orderByDesc('created_at')
            ->limit(200)
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'balance' => (float) ($u->wallet?->balance ?? 0),
                'last_login_at' => $u->last_login_at?->toIso8601String(),
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    public function employees(): JsonResponse
    {
        $rows = User::query()
            ->whereHas('roles', fn ($q) => $q->whereIn('name', ['employee', 'admin', 'super_admin', 'accountant']))
            ->with('roles')
            ->orderBy('name')
            ->limit(200)
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'roles' => $u->roles->pluck('name')->sort()->implode(', '),
                'last_login_at' => $u->last_login_at?->toIso8601String(),
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    public function employeeLogs(Request $request, int|string $userId): JsonResponse
    {
        $uid = (int) $userId;

        $entries = Transaction::query()
            ->where(function ($q) use ($uid) {
                $q->where('user_id', $uid)
                    ->orWhereHas('wallet', fn ($w) => $w->where('user_id', $uid));
            })
            ->orderByDesc('created_at')
            ->limit(80)
            ->get()
            ->map(fn (Transaction $t) => [
                'at' => $t->created_at?->toIso8601String(),
                'label' => (string) $t->type,
                'amount' => $t->amount !== null ? (float) $t->amount : null,
                'status' => (string) $t->status,
                'detail' => $t->description,
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'user_id' => $uid,
                'entries' => $entries,
            ],
        ]);
    }

    public function accountant(): JsonResponse
    {
        return $this->widgets();
    }

    public function dormantAccounts(): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $this->dormantCustomerRows()]);
    }

    public function zeroBalance(): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $this->zeroBalanceCustomerRows()]);
    }

    public function employeeActivity(): JsonResponse
    {
        $rows = User::query()
            ->role('employee')
            ->orderByDesc('last_login_at')
            ->limit(100)
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'last_login_at' => $u->last_login_at?->toIso8601String(),
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    /**
     * @return array<int, array{id:int, name:string, email:string, last_login_at:?string, balance:float}>
     */
    private function dormantCustomerRows(): array
    {
        return User::query()
            ->role('customer')
            ->where(function ($q) {
                $q->whereNull('last_login_at')
                    ->orWhere('last_login_at', '<', now()->subDays(14));
            })
            ->with('wallet')
            ->orderBy('last_login_at')
            ->limit(500)
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'last_login_at' => $u->last_login_at?->toIso8601String(),
                'balance' => (float) ($u->wallet?->balance ?? 0),
            ])
            ->all();
    }

    /**
     * @return array<int, array{id:int, name:string, email:string, balance:float}>
     */
    private function zeroBalanceCustomerRows(): array
    {
        return User::query()
            ->role('customer')
            ->where(function ($q) {
                $q->whereDoesntHave('wallet')
                    ->orWhereHas('wallet', fn ($w) => $w->where('balance', '<=', 0));
            })
            ->with('wallet')
            ->limit(500)
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'balance' => (float) ($u->wallet?->balance ?? 0),
            ])
            ->all();
    }

    public function export(Request $request): JsonResponse|StreamedResponse
    {
        $format = strtolower((string) $request->get('format', 'csv'));
        $kind = (string) $request->get('kind', 'overview');

        if ($format === 'json') {
            return response()->json([
                'success' => true,
                'data' => [
                    'widgets' => $this->buildWidgetPayload(),
                    'kind' => $kind,
                ],
            ]);
        }

        if ($format === 'csv') {
            $widgets = $this->buildWidgetPayload();
            $filename = 'yalla-media-report-'.date('Y-m-d-His').'.csv';

            return response()->streamDownload(function () use ($widgets, $kind) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['Yalla Media', 'Report', gmdate('c')]);
                fputcsv($out, ['Report kind', $kind]);
                fputcsv($out, []);
                fputcsv($out, ['KPI', 'Value']);
                foreach ($widgets['kpis'] ?? [] as $k => $v) {
                    fputcsv($out, [(string) $k, is_scalar($v) ? (string) $v : json_encode($v)]);
                }
                fputcsv($out, []);
                fputcsv($out, ['Role', 'Count']);
                foreach ($widgets['role_distribution'] ?? [] as $row) {
                    fputcsv($out, [(string) ($row['role'] ?? ''), (string) ($row['count'] ?? '')]);
                }
                fputcsv($out, []);
                fputcsv($out, ['Metric', 'Amount']);
                foreach ($widgets['balance_bars'] ?? [] as $row) {
                    fputcsv($out, [(string) ($row['name'] ?? ''), (string) ($row['value'] ?? '')]);
                }

                if ($kind === 'dormant') {
                    fputcsv($out, []);
                    fputcsv($out, ['Dormant customers (14d+)']);
                    fputcsv($out, ['ID', 'Name', 'Email', 'Last login (ISO)', 'Balance']);
                    foreach ($this->dormantCustomerRows() as $u) {
                        fputcsv($out, [
                            (string) $u['id'],
                            $u['name'],
                            $u['email'],
                            (string) ($u['last_login_at'] ?? ''),
                            (string) $u['balance'],
                        ]);
                    }
                }

                if ($kind === 'zero') {
                    fputcsv($out, []);
                    fputcsv($out, ['Zero or empty wallet — customers']);
                    fputcsv($out, ['ID', 'Name', 'Email', 'Balance']);
                    foreach ($this->zeroBalanceCustomerRows() as $u) {
                        fputcsv($out, [(string) $u['id'], $u['name'], $u['email'], (string) $u['balance']]);
                    }
                }

                fclose($out);
            }, $filename, [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Unsupported format. Use csv or json; PDF is generated in the browser.',
        ], 422);
    }
}
