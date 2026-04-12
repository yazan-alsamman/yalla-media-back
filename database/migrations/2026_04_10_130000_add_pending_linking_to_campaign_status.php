<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE campaigns MODIFY COLUMN status ENUM(
                'draft',
                'pending_approval',
                'pending_linking',
                'approved',
                'rejected',
                'active',
                'paused',
                'completed',
                'cancelled'
            ) NOT NULL DEFAULT 'draft'");
        }
        // SQLite / pgsql: status is already stored as string-compatible; no change required.
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement("UPDATE campaigns SET status = 'pending_approval' WHERE status = 'pending_linking'");
            DB::statement("ALTER TABLE campaigns MODIFY COLUMN status ENUM(
                'draft',
                'pending_approval',
                'approved',
                'rejected',
                'active',
                'paused',
                'completed',
                'cancelled'
            ) NOT NULL DEFAULT 'draft'");
        }
    }
};
