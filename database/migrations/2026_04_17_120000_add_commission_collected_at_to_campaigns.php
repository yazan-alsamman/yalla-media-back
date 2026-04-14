<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('campaigns')) {
            return;
        }

        Schema::table('campaigns', function (Blueprint $table) {
            if (! Schema::hasColumn('campaigns', 'commission_collected_at')) {
                $table->timestamp('commission_collected_at')->nullable()->after('billing_prepaid_at');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('campaigns')) {
            return;
        }

        Schema::table('campaigns', function (Blueprint $table) {
            if (Schema::hasColumn('campaigns', 'commission_collected_at')) {
                $table->dropColumn('commission_collected_at');
            }
        });
    }
};
