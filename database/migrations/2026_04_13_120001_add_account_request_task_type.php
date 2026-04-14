<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE tasks MODIFY type ENUM(
            'campaign_linking',
            'campaign_uploading',
            'accounting',
            'campaign_tracking',
            'top_up_review',
            'subscription_intake',
            'account_provisioning',
            'ad_account_linking',
            'account_request_review'
        ) NOT NULL");
    }

    public function down(): void
    {
        DB::statement("UPDATE tasks SET type = 'subscription_intake' WHERE type = 'account_request_review'");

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
};
