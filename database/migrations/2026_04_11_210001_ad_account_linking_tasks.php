<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE ad_accounts MODIFY status ENUM('active','inactive','revoked','pending_link') NOT NULL DEFAULT 'active'");

        Schema::table('tasks', function (Blueprint $table) {
            if (! Schema::hasColumn('tasks', 'ad_account_id')) {
                $table->foreignId('ad_account_id')->nullable()->after('campaign_id')
                    ->constrained('ad_accounts')->nullOnDelete();
            }
        });

        DB::statement("ALTER TABLE tasks MODIFY type ENUM(
            'campaign_linking',
            'campaign_uploading',
            'accounting',
            'campaign_tracking',
            'top_up_review',
            'subscription_intake',
            'account_provisioning',
            'ad_account_linking'
        ) NOT NULL");
    }

    public function down(): void
    {
        DB::statement("UPDATE tasks SET type = 'campaign_linking' WHERE type = 'ad_account_linking'");
        DB::statement("UPDATE ad_accounts SET status = 'inactive' WHERE status = 'pending_link'");

        Schema::table('tasks', function (Blueprint $table) {
            if (Schema::hasColumn('tasks', 'ad_account_id')) {
                $table->dropConstrainedForeignId('ad_account_id');
            }
        });

        DB::statement("ALTER TABLE ad_accounts MODIFY status ENUM('active','inactive','revoked') NOT NULL DEFAULT 'active'");

        DB::statement("ALTER TABLE tasks MODIFY type ENUM(
            'campaign_linking',
            'campaign_uploading',
            'accounting',
            'campaign_tracking',
            'top_up_review',
            'subscription_intake',
            'account_provisioning'
        ) NOT NULL");
    }
};
