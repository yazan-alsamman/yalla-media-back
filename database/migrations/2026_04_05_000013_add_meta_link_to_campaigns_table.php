<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->string('meta_link')->nullable()->after('meta_campaign_id');

            // Make ad_account_id nullable since customers no longer provide it
            $table->unsignedBigInteger('ad_account_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropColumn('meta_link');
            $table->unsignedBigInteger('ad_account_id')->nullable(false)->change();
        });
    }
};
