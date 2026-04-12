<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE users MODIFY employee_type ENUM('campaign_linking','campaign_uploading','accounting','campaign_tracking') NULL COMMENT 'Only for employee role users'");
    }

    public function down(): void
    {
        DB::statement("UPDATE users SET employee_type = NULL WHERE employee_type = 'campaign_tracking'");
        DB::statement("ALTER TABLE users MODIFY employee_type ENUM('campaign_linking','campaign_uploading','accounting') NULL COMMENT 'Only for employee role users'");
    }
};
