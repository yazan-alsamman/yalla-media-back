<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('account_requests')) {
            return;
        }

        Schema::table('account_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('account_requests', 'source')) {
                $table->string('source', 32)->default('app')->after('whatsapp');
            }
            if (! Schema::hasColumn('account_requests', 'created_by_user_id')) {
                $table->foreignId('created_by_user_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('account_requests')) {
            return;
        }

        Schema::table('account_requests', function (Blueprint $table) {
            if (Schema::hasColumn('account_requests', 'created_by_user_id')) {
                $table->dropConstrainedForeignId('created_by_user_id');
            }
            if (Schema::hasColumn('account_requests', 'source')) {
                $table->dropColumn('source');
            }
        });
    }
};
