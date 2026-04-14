<?php

return [
    /** عند false يُمنع POST /api/auth/register لحسابات العملاء (يُستخدم طلب الاشتراك). */
    'allow_customer_self_register' => filter_var(env('YALLA_ALLOW_CUSTOMER_SELF_REGISTER', false), FILTER_VALIDATE_BOOL),

    'low_balance_threshold' => (float) env('LOW_BALANCE_THRESHOLD', 15),

    /** Commission applied to customer-entered campaign base budget (e.g. 0.30 = +30%). */
    'campaign_commission_rate' => (float) env('YALLA_CAMPAIGN_COMMISSION_RATE', 0.30),

    /** Minimum customer daily budget (USD) before commission. */
    'campaign_min_daily_budget' => (float) env('YALLA_CAMPAIGN_MIN_DAILY_BUDGET', 10),

    'inactive_user_days' => (int) env('INACTIVE_USER_DAYS', 30),
    'task_sla_hours' => (int) env('TASK_SLA_HOURS', 48),
    'campaign_insights_sync_minutes' => (int) env('CAMPAIGN_INSIGHTS_SYNC_MINUTES', 5),

    'meta_sync_queue' => (string) env('YALLA_META_SYNC_QUEUE', 'meta-sync'),

    'meta_insights_lookback_days' => (int) env('YALLA_META_INSIGHTS_LOOKBACK_DAYS', 7),

    'meta_token_refresh_warn_days' => (int) env('YALLA_META_TOKEN_REFRESH_WARN_DAYS', 7),

    'employee_session_idle_hours' => (int) env('YALLA_EMPLOYEE_SESSION_IDLE_HOURS', 2),

    'task_escalation_admin_hours_after_due' => (int) env('YALLA_TASK_ESCALATION_ADMIN_HOURS', 24),
    'task_escalation_super_admin_hours_after_due' => (int) env('YALLA_TASK_ESCALATION_SUPER_HOURS', 72),

    'jobs' => [
        'sync_campaign_insights' => [
            'tries' => (int) env('YALLA_JOB_SYNC_CAMPAIGN_TRIES', 5),
            'backoff_seconds' => array_map('intval', explode(',', (string) env('YALLA_JOB_SYNC_CAMPAIGN_BACKOFF', '60,300,900,1800,3600'))),
        ],
        'sync_all_campaigns' => [
            'tries' => (int) env('YALLA_JOB_SYNC_ALL_TRIES', 3),
            'backoff_seconds' => array_map('intval', explode(',', (string) env('YALLA_JOB_SYNC_ALL_BACKOFF', '30,120,300'))),
        ],
        'send_notification' => [
            'tries' => (int) env('YALLA_JOB_NOTIFICATION_TRIES', 5),
            'backoff_seconds' => array_map('intval', explode(',', (string) env('YALLA_JOB_NOTIFICATION_BACKOFF', '10,60,300,900,1800'))),
        ],
        'check_low_balances' => [
            'tries' => (int) env('YALLA_JOB_LOW_BALANCE_TRIES', 3),
            'backoff_seconds' => array_map('intval', explode(',', (string) env('YALLA_JOB_LOW_BALANCE_BACKOFF', '30,120,300'))),
        ],
        'monitor_overdue_tasks' => [
            'tries' => (int) env('YALLA_JOB_OVERDUE_TRIES', 3),
            'backoff_seconds' => array_map('intval', explode(',', (string) env('YALLA_JOB_OVERDUE_BACKOFF', '30,120,300'))),
        ],
        'notify_inactive_customers' => [
            'tries' => (int) env('YALLA_JOB_INACTIVE_TRIES', 3),
            'backoff_seconds' => array_map('intval', explode(',', (string) env('YALLA_JOB_INACTIVE_BACKOFF', '60,300,900'))),
        ],
    ],
];
