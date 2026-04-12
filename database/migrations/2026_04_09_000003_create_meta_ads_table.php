<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meta_ads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ad_account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('meta_ad_set_id')->constrained('meta_ad_sets')->cascadeOnDelete();
            $table->string('meta_ad_id')->unique();
            $table->string('name')->nullable();
            $table->string('status', 64)->nullable();
            $table->string('effective_status', 64)->nullable();
            $table->text('creative_summary')->nullable();
            $table->json('raw_snapshot')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'meta_ad_set_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meta_ads');
    }
};
