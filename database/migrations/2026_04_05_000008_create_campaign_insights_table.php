<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaign_insights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->onDelete('cascade');
            $table->foreignId('ad_account_id')->constrained()->onDelete('cascade');
            $table->date('date'); // insight date (daily granularity)
            $table->unsignedBigInteger('impressions')->default(0);
            $table->unsignedBigInteger('clicks')->default(0);
            $table->unsignedBigInteger('reach')->default(0);
            $table->decimal('spend', 12, 4)->default(0);
            $table->decimal('cpc', 10, 4)->nullable(); // cost per click
            $table->decimal('cpm', 10, 4)->nullable(); // cost per 1000 impressions
            $table->decimal('ctr', 8, 4)->nullable(); // click-through rate %
            $table->unsignedBigInteger('conversions')->default(0);
            $table->decimal('cost_per_conversion', 10, 4)->nullable();
            $table->unsignedBigInteger('messages')->default(0); // for message campaigns
            $table->unsignedBigInteger('link_clicks')->default(0); // for visit campaigns
            $table->unsignedBigInteger('post_engagements')->default(0); // for interaction campaigns
            $table->unsignedBigInteger('video_views')->default(0); // for view campaigns
            $table->decimal('frequency', 8, 4)->nullable();
            $table->json('raw_data')->nullable(); // full Meta API response
            $table->timestamps();

            $table->unique(['campaign_id', 'date']); // one insight per campaign per day
            $table->index(['ad_account_id', 'date']);
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_insights');
    }
};
