<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ensures `customer_tier` exists (VVIP / tier logic).
 * Safe if 2026_04_11_200000_crm_workflow_schema already added it, or if that migration was never applied.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'customer_tier')) {
                $table->string('customer_tier', 16)->nullable()->after('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'customer_tier')) {
                $table->dropColumn('customer_tier');
            }
        });
    }
};
