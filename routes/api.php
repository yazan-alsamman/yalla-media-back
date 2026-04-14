<?php

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\CampaignTypeController;
use App\Http\Controllers\Api\Customer\AdAccountController;
use App\Http\Controllers\Api\Customer\CampaignController;
use App\Http\Controllers\Api\Customer\DashboardController;
use App\Http\Controllers\Api\Customer\NotificationController;
use App\Http\Controllers\Api\Customer\WalletController;
use App\Http\Controllers\Api\Employee\CampaignManagementController;
use App\Http\Controllers\Api\Employee\TaskController;
use App\Http\Controllers\Api\Accountant\FinanceController;
use App\Http\Controllers\Api\Accountant\ReceiptController;
use App\Http\Controllers\Api\Accountant\TopUpMethodController;
use App\Http\Controllers\Api\Accountant\TopUpRequestController as AccountantTopUpRequestController;
use App\Http\Controllers\Api\Admin\ClientAlertsController;
use App\Http\Controllers\Api\Admin\DailyReportController;
use App\Http\Controllers\Api\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Api\Admin\OperationsPulseController;
use App\Http\Controllers\Api\Admin\ReceiptManagementController;
use App\Http\Controllers\Api\Admin\ReportController;
use App\Http\Controllers\Api\Admin\SettingsController;
use App\Http\Controllers\Api\Admin\SubscriptionRequestAdminController;
use App\Http\Controllers\Api\Admin\SystemMaintenanceController;
use App\Http\Controllers\Api\Admin\UserManagementController;
use App\Http\Controllers\Api\Admin\WalletManagementController;
use App\Http\Controllers\Api\Admin\AccountRequestAdminController;
use App\Http\Controllers\Api\Admin\AdAccountDirectoryController;
use App\Http\Controllers\Api\Admin\InvoiceDirectoryController;
use App\Http\Controllers\Api\Customer\BillController;
use App\Http\Controllers\Api\Customer\CustomerReceiptController;
use App\Http\Controllers\Api\MetaApiController;
use App\Http\Controllers\Api\MetaOAuthController;
use App\Http\Controllers\Api\MetaStaffInsightController;
use App\Http\Controllers\Api\MetaWebhookController;
use App\Http\Controllers\Api\AccountRequestController;
use App\Http\Controllers\Api\SubscriptionRequestController;
use App\Http\Controllers\Api\UnifiedDashboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

Route::post('/subscription-requests', [SubscriptionRequestController::class, 'store']);
Route::post('/account-requests', [AccountRequestController::class, 'store']);

Route::get('/campaign-types', [CampaignTypeController::class, 'index']);

Route::get('/meta/callback', [MetaOAuthController::class, 'callback']);

Route::get('/meta/webhook', [MetaWebhookController::class, 'verify']);
Route::post('/meta/webhook', [MetaWebhookController::class, 'handle']);

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'check_status'])->group(function () {

    Route::get('/dashboard', UnifiedDashboardController::class);

    Route::prefix('auth')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/change-password', [AuthController::class, 'changePassword']);
        Route::put('/profile', [AuthController::class, 'updateProfile']);
        Route::put('/fcm-token', [AuthController::class, 'updateFcmToken']);
    });

    Route::prefix('notifications')->group(function () {
        Route::get('/', [NotificationController::class, 'index']);
        Route::put('/read-all', [NotificationController::class, 'markAllAsRead']);
        Route::put('/{id}/read', [NotificationController::class, 'markAsRead']);
        Route::delete('/{id}', [NotificationController::class, 'destroy']);
    });

    Route::middleware(['role:customer|super_admin'])->prefix('meta')->group(function () {
        Route::get('/auth-url', [MetaOAuthController::class, 'authUrl']);
        Route::get('/connection', [MetaApiController::class, 'connection']);
        Route::post('/disconnect', [MetaApiController::class, 'disconnect']);
        Route::get('/ad-accounts', [MetaApiController::class, 'listAdAccounts']);
        Route::post('/sync/ad-accounts', [MetaApiController::class, 'syncAdAccounts']);
        Route::get('/graph/campaigns', [MetaApiController::class, 'graphCampaigns']);
        Route::post('/graph/campaigns/{metaCampaignId}/pause', [MetaApiController::class, 'pauseGraphCampaign']);
        Route::post('/graph/campaigns/{metaCampaignId}/activate', [MetaApiController::class, 'activateGraphCampaign']);
        Route::post('/sync/insights', [MetaApiController::class, 'syncInsights']);
        Route::post('/sync/ad-insights', [MetaApiController::class, 'syncAdInsights']);
        Route::post('/sync/ad-sets', [MetaApiController::class, 'syncAdSets']);
        Route::post('/sync/ads', [MetaApiController::class, 'syncAds']);
        Route::get('/stored/ad-sets', [MetaApiController::class, 'storedAdSets']);
        Route::get('/stored/ads', [MetaApiController::class, 'storedAds']);
        Route::get('/campaign-insights-series', [MetaApiController::class, 'campaignInsightSeries']);
        Route::get('/ad-insights-series', [MetaApiController::class, 'adInsightSeries']);
    });

    Route::middleware(['role:customer'])->prefix('customer')->group(function () {

        Route::get('/dashboard', [DashboardController::class, 'index']);

        Route::apiResource('ad-accounts', AdAccountController::class);
        Route::post('/ad-accounts/{id}/refresh-token', [AdAccountController::class, 'refreshToken']);
        Route::post('/ad-accounts/{id}/sync', [AdAccountController::class, 'sync']);

        Route::apiResource('campaigns', CampaignController::class);
        Route::get('/campaigns/{id}/insights', [CampaignController::class, 'insights']);
        Route::post('/campaigns/{id}/insights/sync', [CampaignController::class, 'syncInsightsFromMeta']);

        Route::get('/wallet', [WalletController::class, 'show']);
        Route::get('/wallet/transactions', [WalletController::class, 'transactions']);
        Route::get('/wallet/top-up-methods', [WalletController::class, 'topUpMethods']);
        Route::post('/wallet/top-up-request', [WalletController::class, 'requestTopUp']);
        Route::get('/wallet/top-up-requests', [WalletController::class, 'topUpRequests']);
        Route::get('/wallet/top-up-requests/{id}/proof', [WalletController::class, 'topUpProof']);

        Route::get('/receipts', [CustomerReceiptController::class, 'mine']);
        Route::post('/receipts', [CustomerReceiptController::class, 'store']);

        Route::get('/bills/summary', [BillController::class, 'summary']);
        Route::get('/bills', [BillController::class, 'index']);
    });

    Route::middleware(['role:employee|super_admin'])->prefix('employee')->group(function () {

        Route::get('/campaigns', [CampaignManagementController::class, 'index']);
        Route::get('/campaigns/pending', [CampaignManagementController::class, 'pending']);
        Route::get('/campaigns/{id}', [CampaignManagementController::class, 'show']);
        Route::post('/campaigns/{id}/complete-linking', [CampaignManagementController::class, 'completeLinking']);
        Route::post('/campaigns/{id}/approve', [CampaignManagementController::class, 'approve']);
        Route::post('/campaigns/{id}/reject', [CampaignManagementController::class, 'reject']);
        Route::post('/campaigns/{id}/pause', [CampaignManagementController::class, 'pause']);
        Route::post('/campaigns/{id}/resume', [CampaignManagementController::class, 'resume']);
        Route::post('/campaigns/{id}/set-link', [CampaignManagementController::class, 'setMetaLink']);
        Route::post('/campaigns/{id}/sync', [CampaignManagementController::class, 'syncInsights']);
        Route::get('/campaigns/{id}/insights/stored', [CampaignManagementController::class, 'storedInsights']);
        Route::delete('/campaigns/{id}', [CampaignManagementController::class, 'destroy'])
            ->middleware(['role:super_admin']);

        Route::get('/meta/stored-insights-summary', [MetaStaffInsightController::class, 'employeeSummary']);

        Route::get('/ad-accounts', [AdAccountDirectoryController::class, 'index']);
        Route::get('/ad-accounts/{id}', [AdAccountDirectoryController::class, 'show']);
    });

    Route::middleware(['role:employee|accountant|admin|super_admin'])->prefix('tasks')->group(function () {

        Route::get('/', [TaskController::class, 'index']);
        Route::get('/my', [TaskController::class, 'myTasks']);
        Route::get('/stats', [TaskController::class, 'stats']);
        Route::post('/{id}/escalate', [TaskController::class, 'escalate'])
            ->middleware(['role:employee|accountant']);
        Route::get('/{id}', [TaskController::class, 'show']);
        Route::post('/{id}/notify-password-change', [TaskController::class, 'notifyPasswordChange']);
        Route::put('/{id}/start', [TaskController::class, 'start']);
        Route::put('/{id}/complete', [TaskController::class, 'complete']);

        Route::post('/', [TaskController::class, 'store'])->middleware(['role:super_admin']);
        Route::put('/{id}/priority', [TaskController::class, 'updatePriority'])->middleware(['role:super_admin']);

        Route::middleware(['role:admin|super_admin'])->group(function () {
            Route::put('/{id}/reassign', [TaskController::class, 'reassign']);
            Route::put('/{id}/cancel', [TaskController::class, 'cancel']);
        });
    });

    Route::middleware(['accounting_staff'])->prefix('accountant')->group(function () {

        Route::get('/wallet/pending-requests', [WalletManagementController::class, 'pendingRequests']);
        Route::post('/wallet/pending-requests/{id}/approve', [WalletManagementController::class, 'approvePendingRequest']);
        Route::post('/wallet/pending-requests/{id}/reject', [WalletManagementController::class, 'rejectPendingRequest']);

        Route::get('/top-up-methods', [TopUpMethodController::class, 'index']);
        Route::post('/top-up-methods', [TopUpMethodController::class, 'store']);
        Route::put('/top-up-methods/{id}', [TopUpMethodController::class, 'update']);
        Route::delete('/top-up-methods/{id}', [TopUpMethodController::class, 'destroy']);

        Route::get('/top-up-requests', [AccountantTopUpRequestController::class, 'index']);
        Route::get('/top-up-requests/{id}', [AccountantTopUpRequestController::class, 'show']);
        Route::get('/top-up-requests/{id}/proof', [AccountantTopUpRequestController::class, 'proof']);
        Route::post('/top-up-requests/{id}/approve', [AccountantTopUpRequestController::class, 'approve']);
        Route::post('/top-up-requests/{id}/reject', [AccountantTopUpRequestController::class, 'reject']);

        Route::get('/receipts', [ReceiptController::class, 'index']);
        Route::post('/receipts', [ReceiptController::class, 'store']);
        Route::get('/receipts/{id}', [ReceiptController::class, 'show']);
        Route::post('/receipts/{id}/approve', [ReceiptController::class, 'approve']);
        Route::post('/receipts/{id}/reject', [ReceiptController::class, 'reject']);

        Route::get('/wallets', [FinanceController::class, 'wallets']);
        Route::get('/transactions', [FinanceController::class, 'transactions']);
        Route::get('/profits', [FinanceController::class, 'profits']);

        Route::get('/invoices', [InvoiceDirectoryController::class, 'index']);

        Route::get('/meta/stored-insights-summary', [MetaStaffInsightController::class, 'accountantSummary']);
    });

    Route::middleware(['role:admin|super_admin'])->prefix('admin')->group(function () {

        Route::get('/dashboard', [AdminDashboardController::class, 'index']);

        Route::apiResource('users', UserManagementController::class);

        Route::get('/client-alerts', [ClientAlertsController::class, 'index']);

        Route::get('/subscription-requests', [SubscriptionRequestAdminController::class, 'index']);
        Route::post('/subscription-requests/{id}/link-user', [SubscriptionRequestAdminController::class, 'linkUser']);
        Route::post('/subscription-requests/{id}/reject', [SubscriptionRequestAdminController::class, 'reject']);

        Route::get('/account-requests', [AccountRequestAdminController::class, 'index']);
        Route::post('/account-requests/{id}/accept', [AccountRequestAdminController::class, 'accept']);
        Route::post('/account-requests/{id}/reject', [AccountRequestAdminController::class, 'reject']);

        Route::post('/wallets/top-up', [WalletManagementController::class, 'topUp']);
    });

    Route::middleware(['role:super_admin'])->prefix('admin')->group(function () {

        Route::post('/account-requests', [AccountRequestAdminController::class, 'store']);

        Route::get('/wallets/pending-requests', [WalletManagementController::class, 'pendingRequests']);
        Route::post('/wallets/pending-requests/{id}/approve', [WalletManagementController::class, 'approvePendingRequest']);
        Route::post('/wallets/pending-requests/{id}/reject', [WalletManagementController::class, 'rejectPendingRequest']);

        Route::get('/receipts', [ReceiptManagementController::class, 'index']);
        Route::get('/receipts/pending', [ReceiptManagementController::class, 'pending']);
        Route::post('/receipts/{id}/approve', [ReceiptManagementController::class, 'approve']);
        Route::post('/receipts/{id}/reject', [ReceiptManagementController::class, 'reject']);

        Route::get('/settings', [SettingsController::class, 'index']);
        Route::put('/settings', [SettingsController::class, 'update']);
        Route::get('/campaign-types', [SettingsController::class, 'campaignTypes']);
        Route::put('/campaign-types/{id}', [SettingsController::class, 'updateCampaignType']);

        Route::get('/operations/pulse', [OperationsPulseController::class, 'pulse']);
        Route::post('/system/notify-inactive', [SystemMaintenanceController::class, 'notifyInactive']);

        Route::get('/ad-accounts', [AdAccountDirectoryController::class, 'index']);
        Route::get('/ad-accounts/{id}', [AdAccountDirectoryController::class, 'show']);
        Route::put('/ad-accounts/{id}', [AdAccountDirectoryController::class, 'update']);
        Route::get('/invoices', [InvoiceDirectoryController::class, 'index']);

        Route::get('/daily-report', [DailyReportController::class, 'show']);
        Route::post('/daily-report/regenerate', [DailyReportController::class, 'regenerate']);
    });

    $reportRoutes = function () {
        Route::get('/widgets', [ReportController::class, 'widgets']);
        Route::get('/financial', [ReportController::class, 'financial']);
        Route::get('/campaigns', [ReportController::class, 'campaigns']);
        Route::get('/customers', [ReportController::class, 'customers']);
        Route::get('/employees', [ReportController::class, 'employees']);
        Route::get('/employees/{userId}/logs', [ReportController::class, 'employeeLogs']);
        Route::get('/accountant', [ReportController::class, 'accountant']);
        Route::get('/dormant-accounts', [ReportController::class, 'dormantAccounts']);
        Route::get('/zero-balance', [ReportController::class, 'zeroBalance']);
        Route::get('/employee-activity', [ReportController::class, 'employeeActivity']);
        Route::get('/employee-activity/{userId}/logs', [ReportController::class, 'employeeLogs']);
        Route::get('/export', [ReportController::class, 'export']);
    };

    Route::middleware(['role:super_admin'])->prefix('reports')->group($reportRoutes);
});
