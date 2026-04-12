<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meta_ad_insights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('meta_ad_row_id')->constrained('meta_ads')->cascadeOnDelete();
            $table->date('date');
            $table->unsignedBigInteger('impressions')->default(0);
            $table->unsignedBigInteger('clicks')->default(0);
            $table->unsignedBigInteger('reach')->default(0);
            $table->decimal('spend', 14, 4)->default(0);
            $table->decimal('ctr', 12, 6)->nullable();
            $table->unsignedInteger('conversions')->default(0);
            $table->json('raw_data')->nullable();
            $table->timestamps();

            $table->unique(['meta_ad_row_id', 'date'], 'meta_ad_insights_ad_date_unique');
            $table->index(['user_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meta_ad_insights');
    }
};
