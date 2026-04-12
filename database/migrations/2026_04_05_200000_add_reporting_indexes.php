<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── Composite indexes for report queries ──────────────────

        Schema::table('transactions', function (Blueprint $table) {
            $table->index(['type', 'status', 'created_at'], 'txn_type_status_date');
            $table->index(['user_id', 'type', 'created_at'], 'txn_user_type_date');
        });

        Schema::table('campaign_insights', function (Blueprint $table) {
            $table->index(['campaign_id', 'date'], 'ci_campaign_date');
            $table->index(['date', 'spend'], 'ci_date_spend');
        });

        Schema::table('campaigns', function (Blueprint $table) {
            $table->index(['status', 'user_id'], 'camp_status_user');
            $table->index(['campaign_type_id', 'status'], 'camp_type_status');
            $table->index(['reviewed_by', 'status'], 'camp_reviewer_status');
        });

        Schema::table('receipts', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'rcpt_status_date');
            $table->index(['approved_by', 'status'], 'rcpt_approver_status');
        });

        Schema::table('employee_logs', function (Blueprint $table) {
            $table->index(['user_id', 'action', 'created_at'], 'elog_user_action_date');
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->index(['user_id', 'action', 'created_at'], 'alog_user_action_date');
        });

        Schema::table('wallets', function (Blueprint $table) {
            $table->index(['balance'], 'wallet_balance');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex('txn_type_status_date');
            $table->dropIndex('txn_user_type_date');
        });
        Schema::table('campaign_insights', function (Blueprint $table) {
            $table->dropIndex('ci_campaign_date');
            $table->dropIndex('ci_date_spend');
        });
        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropIndex('camp_status_user');
            $table->dropIndex('camp_type_status');
            $table->dropIndex('camp_reviewer_status');
        });
        Schema::table('receipts', function (Blueprint $table) {
            $table->dropIndex('rcpt_status_date');
            $table->dropIndex('rcpt_approver_status');
        });
        Schema::table('employee_logs', function (Blueprint $table) {
            $table->dropIndex('elog_user_action_date');
        });
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropIndex('alog_user_action_date');
        });
        Schema::table('wallets', function (Blueprint $table) {
            $table->dropIndex('wallet_balance');
        });
    }
};
