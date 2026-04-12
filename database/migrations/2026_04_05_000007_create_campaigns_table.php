<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('ad_account_id')->constrained()->onDelete('cascade');
            $table->foreignId('campaign_type_id')->constrained()->onDelete('restrict');
            $table->string('meta_campaign_id')->nullable()->unique(); // from Meta API
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('status', [
                'draft',
                'pending_approval',
                'approved',
                'rejected',
                'active',
                'paused',
                'completed',
                'cancelled'
            ])->default('draft');
            $table->decimal('budget', 12, 2);
            $table->decimal('daily_budget', 12, 2)->nullable();
            $table->decimal('amount_spent', 12, 2)->default(0.00);
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('objective')->nullable(); // Meta campaign objective
            $table->json('targeting')->nullable(); // audience targeting criteria
            $table->json('creatives')->nullable(); // ad creatives data
            $table->string('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'status']);
            $table->index('ad_account_id');
            $table->index('campaign_type_id');
            $table->index('meta_campaign_id');
            $table->index('status');
            $table->index(['start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaigns');
    }
};
