# Yalla Media System — Database Schema & Architecture

## ERD (Entity Relationship Diagram)

```
┌──────────────────┐       ┌──────────────────────┐
│   roles           │◄──M2M──│       users           │
│ (spatie)          │       │──────────────────────│
│──────────────────│       │ id                   │
│ id, name, guard  │       │ name, email, password│
│                  │       │ phone, avatar        │
│  permissions     │       │ status, language     │
│  (spatie M2M)    │       │ theme, platform      │
└──────────────────┘       │ last_login_at        │
                           │ fcm_token            │
                           └──────┬───────────────┘
                                  │
              ┌───────────────────┼────────────────────────────┐
              │                   │                            │
              ▼                   ▼                            ▼
┌─────────────────┐  ┌──────────────────┐        ┌──────────────────┐
│    wallets      │  │   ad_accounts    │        │  employee_logs   │
│─────────────────│  │──────────────────│        │──────────────────│
│ id              │  │ id               │        │ id               │
│ user_id (FK)    │  │ user_id (FK)     │        │ user_id (FK)     │
│ balance         │  │ meta_ad_account_id│       │ action           │
│ total_deposited │  │ name             │        │ logged_in_at     │
│ total_spent     │  │ access_token ⚿   │        │ logged_out_at    │
│ currency        │  │ refresh_token ⚿  │        │ session_duration │
└───────┬─────────┘  │ token_expires_at │        └──────────────────┘
        │            │ status           │
        ▼            └──────┬───────────┘
┌─────────────────┐         │
│  transactions   │         ▼
│─────────────────│  ┌──────────────────┐     ┌──────────────────┐
│ id              │  │    campaigns     │     │  campaign_types  │
│ wallet_id (FK)  │  │──────────────────│     │──────────────────│
│ user_id (FK)    │  │ id               │     │ id               │
│ performed_by    │  │ user_id (FK)     │     │ name, slug       │
│ type            │  │ ad_account_id(FK)│     │ metric_name      │
│ amount          │  │ campaign_type_id │◄────│ rate_per_dollar  │
│ balance_before  │  │ meta_campaign_id │     │ is_active        │
│ balance_after   │  │ name, budget     │     └──────────────────┘
│ reference_type  │  │ daily_budget     │
│ reference_id    │  │ amount_spent     │
│ status          │  │ status           │
└─────────────────┘  │ start_date       │
                     │ end_date         │
                     │ reviewed_by (FK) │
                     └──────┬───────────┘
                            │
                            ▼
                     ┌──────────────────────┐
                     │  campaign_insights   │
                     │──────────────────────│
                     │ id                   │
                     │ campaign_id (FK)     │
                     │ ad_account_id (FK)   │
                     │ date (UNIQUE w/camp) │
                     │ impressions, clicks  │
                     │ reach, spend         │
                     │ cpc, cpm, ctr        │
                     │ messages, link_clicks│
                     │ post_engagements     │
                     │ video_views          │
                     │ raw_data (JSON)      │
                     └──────────────────────┘

┌─────────────────┐  ┌──────────────────┐  ┌──────────────────┐
│    receipts     │  │  notifications   │  │  activity_logs   │
│─────────────────│  │──────────────────│  │──────────────────│
│ id              │  │ id (UUID)        │  │ id               │
│ user_id (FK)    │  │ user_id (FK)     │  │ user_id (FK)     │
│ uploaded_by(FK) │  │ type, title      │  │ action           │
│ amount          │  │ body, data(JSON) │  │ subject_type     │
│ receipt_number  │  │ channel          │  │ subject_id       │
│ file_path       │  │ is_read, read_at │  │ properties(JSON) │
│ status          │  └──────────────────┘  └──────────────────┘
│ approved_by(FK) │
└─────────────────┘

┌──────────────────┐
│ system_settings  │
│──────────────────│
│ id               │
│ key (UNIQUE)     │
│ value, type      │
│ group            │
└──────────────────┘
```

⚿ = encrypted at rest via Laravel's `encrypted` cast

---

## Table Relationships Summary

| Relationship | Type | FK / Pivot |
|---|---|---|
| User → Wallet | One-to-One | `wallets.user_id` |
| User → AdAccounts | One-to-Many | `ad_accounts.user_id` |
| User → Campaigns | One-to-Many | `campaigns.user_id` |
| User → Transactions | One-to-Many | `transactions.user_id` |
| User → Receipts | One-to-Many | `receipts.user_id` |
| User → EmployeeLogs | One-to-Many | `employee_logs.user_id` |
| User → Notifications | One-to-Many | `notifications.user_id` |
| User → Roles | Many-to-Many | `model_has_roles` (spatie) |
| User → Permissions | Many-to-Many | `model_has_permissions` (spatie) |
| Wallet → Transactions | One-to-Many | `transactions.wallet_id` |
| AdAccount → Campaigns | One-to-Many | `campaigns.ad_account_id` |
| AdAccount → CampaignInsights | One-to-Many | `campaign_insights.ad_account_id` |
| CampaignType → Campaigns | One-to-Many | `campaigns.campaign_type_id` |
| Campaign → CampaignInsights | One-to-Many | `campaign_insights.campaign_id` |
| Campaign → Reviewer (User) | Many-to-One | `campaigns.reviewed_by` |
| Receipt → Customer (User) | Many-to-One | `receipts.user_id` |
| Receipt → Uploader (User) | Many-to-One | `receipts.uploaded_by` |
| Receipt → Approver (User) | Many-to-One | `receipts.approved_by` |
| Transaction → Performer (User) | Many-to-One | `transactions.performed_by` |

---

## Indexing Strategy

### Primary Indexes
Every table uses auto-incrementing `id` as PK (except `notifications` which uses UUID).

### Unique Indexes
- `users.email`
- `ad_accounts.meta_ad_account_id`
- `campaigns.meta_campaign_id`
- `campaign_types.slug`
- `campaign_insights.(campaign_id, date)` — composite unique
- `receipts.receipt_number`
- `system_settings.key`
- `wallets.user_id` — one wallet per user

### Query-Optimized Indexes
- `transactions.(wallet_id, created_at)` — balance history pagination
- `transactions.(user_id, type)` — filtered transaction lists
- `campaigns.(user_id, status)` — customer dashboard
- `campaign_insights.(ad_account_id, date)` — account-level reporting
- `employee_logs.(user_id, created_at)` — activity reports
- `notifications.(user_id, is_read)` — unread count
- `receipts.(user_id, status)` — pending receipts

---

## Roles & Permissions Matrix

| Permission | Super Admin | Admin | Employee | Accountant | Customer |
|---|:---:|:---:|:---:|:---:|:---:|
| users.create_super_admin | ✅ | ❌ | ❌ | ❌ | ❌ |
| users.create_admin | ✅ | ✅ | ❌ | ❌ | ❌ |
| users.view/create/edit/delete | ✅ | ✅ | ❌ | ❌ | ❌ |
| campaigns.view (all) | ✅ | ✅ | ✅ | ❌ | ❌ |
| campaigns.view_own | ✅ | ✅ | ✅ | ❌ | ✅ |
| campaigns.approve/reject | ✅ | ✅ | ✅ | ❌ | ❌ |
| campaigns.create | ✅ | ✅ | ❌ | ❌ | ✅ |
| wallets.view_all | ✅ | ✅ | ❌ | ✅ | ❌ |
| wallets.add_balance | ✅ | ✅ | ❌ | ✅ | ❌ |
| profits.view | ✅ | ✅ | ❌ | ✅ | ❌ |
| receipts.create | ✅ | ✅ | ❌ | ✅ | ❌ |
| receipts.approve | ✅ | ✅ | ❌ | ❌ | ❌ |
| reports.financial | ✅ | ✅ | ❌ | ❌ | ❌ |
| reports.dormant_accounts | ✅ | ❌ | ❌ | ❌ | ❌ |
| reports.zero_balance | ✅ | ❌ | ❌ | ❌ | ❌ |
| reports.employee_activity | ✅ | ❌ | ❌ | ❌ | ❌ |
| settings.manage | ✅ | ✅ | ❌ | ❌ | ❌ |
| ad_accounts.create/delete | ✅ | ✅ | ❌ | ❌ | ✅ |

---

## Meta Ads Integration Architecture

### Token Flow
```
Customer connects Meta account
    │
    ▼
Facebook OAuth → short-lived token (1-2 hours)
    │
    ▼
MetaAdsService::exchangeLongLivedToken()
    │
    ▼
Long-lived token (~60 days) stored encrypted in ad_accounts
    │
    ▼
RefreshMetaTokenJob runs before expiry (scheduled weekly)
    │
    ▼
If refresh fails → mark account as "revoked" → notify customer
```

### Data Sync Flow
```
Laravel Scheduler (every 15 min)
    │
    ▼
SyncAllCampaignsJob (dispatched to queue)
    │
    ▼
Fans out → SyncCampaignInsightsJob per active campaign
    │  (staggered by 0-30s to avoid Meta rate limits)
    ▼
Meta Marketing API → GET /{campaign_id}/insights
    │
    ▼
Upsert into campaign_insights (unique on campaign_id + date)
    │
    ▼
Update campaign.amount_spent from aggregated insights
```

### Scheduler Configuration (`routes/console.php`)
```php
use Illuminate\Support\Facades\Schedule;

// Sync campaign insights every 15 minutes
Schedule::job(new SyncAllCampaignsJob)->everyFifteenMinutes();

// Check low balances every hour
Schedule::job(new CheckLowBalancesJob)->hourly();

// Refresh expiring Meta tokens weekly
Schedule::call(function () {
    AdAccount::where('status', 'active')
        ->where('token_expires_at', '<', now()->addDays(7))
        ->each(fn ($account) => RefreshMetaTokenJob::dispatch($account));
})->weekly();

// Clean old activity logs monthly (keep 6 months)
Schedule::command('model:prune', ['--model' => ActivityLog::class])->monthly();
```

### Queue Configuration
Use a dedicated `meta-sync` queue for API jobs to isolate them from other app jobs:

```env
QUEUE_CONNECTION=redis

# Run workers:
# php artisan queue:work --queue=meta-sync --tries=3 --backoff=60
# php artisan queue:work --queue=default --tries=3
```

### Meta API Rate Limits
- Standard: 200 calls/hour per ad account
- The staggered dispatch in `SyncAllCampaignsJob` prevents hitting limits
- Exponential backoff on the job (60s between retries, 3 attempts)

---

## Environment Variables (`.env`)

```env
# Meta / Facebook
META_APP_ID=your_meta_app_id
META_APP_SECRET=your_meta_app_secret

# config/services.php:
# 'meta' => [
#     'app_id' => env('META_APP_ID'),
#     'app_secret' => env('META_APP_SECRET'),
# ],
```

---

## Performance Considerations

### For 80-200 Concurrent Customers + 6-10 Employees 24/7:

1. **Database**
   - MySQL 8.0+ with InnoDB
   - Connection pooling (default Laravel pool is fine for this scale)
   - Read replicas are NOT needed at this scale

2. **Caching** (Redis recommended)
   - System settings cached for 1 hour (`SystemSetting::getValue()`)
   - Spatie permission cache (automatic)
   - Campaign dashboard stats: cache per-user for 5 minutes

3. **Queues** (Redis)
   - Separate `meta-sync` queue with 2 workers
   - Default queue with 1-2 workers
   - Horizon for monitoring (optional but recommended)

4. **Wallet Operations**
   - Pessimistic locking (`lockForUpdate()`) prevents race conditions
   - All balance changes go through `Wallet::deposit()` / `Wallet::spend()`
   - Every transaction records `balance_before` / `balance_after` for audit

5. **API Rate Limiting**
   - Laravel's built-in throttle middleware: `throttle:60,1` for customers
   - Higher limits for admin panel: `throttle:120,1`

---

## Modular Architecture Suggestion

```
app/
├── Models/              # Eloquent models (delivered)
├── Jobs/                # Queue jobs (delivered)
├── Services/
│   ├── MetaAdsService   # All Meta API calls (delivered)
│   ├── WalletService    # Balance operations (in Wallet model)
│   └── ReportService    # Financial & activity reports
├── Http/
│   ├── Controllers/
│   │   ├── Api/         # Mobile app endpoints (Sanctum auth)
│   │   │   ├── AuthController
│   │   │   ├── CampaignController
│   │   │   ├── WalletController
│   │   │   ├── AdAccountController
│   │   │   └── ProfileController
│   │   └── Admin/       # Web admin panel
│   │       ├── DashboardController
│   │       ├── UserController
│   │       ├── CampaignController
│   │       ├── ReceiptController
│   │       ├── ReportController
│   │       └── SettingsController
│   ├── Middleware/
│   │   └── TrackEmployeeActivity  # Auto-log employee sessions
│   └── Resources/       # API Resources (JSON transformers)
├── Notifications/
│   ├── LowBalanceNotification
│   ├── CampaignApprovedNotification
│   ├── CampaignRejectedNotification
│   ├── ReceiptApprovedNotification
│   └── TokenExpiredNotification
├── Policies/            # Authorization policies per model
└── Exceptions/
    └── InsufficientBalanceException
```

---

## Setup Commands

```bash
# Install dependencies
composer require spatie/laravel-permission
composer require laravel/sanctum

# Run migrations
php artisan migrate

# Seed roles, permissions, campaign types, settings
php artisan db:seed --class=RolesAndPermissionsSeeder
php artisan db:seed --class=CampaignTypesSeeder
php artisan db:seed --class=SystemSettingsSeeder

# Start queue workers
php artisan queue:work --queue=meta-sync --tries=3 --backoff=60 &
php artisan queue:work --queue=default --tries=3 &

# Start scheduler (add to crontab)
# * * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
```
