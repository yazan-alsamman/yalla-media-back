<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ad_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('meta_ad_account_id')->unique(); // act_XXXXXXXXX
            $table->string('name');
            $table->string('account_status')->nullable(); // from Meta: ACTIVE, DISABLED, etc.
            $table->string('currency', 3)->default('USD');
            $table->string('timezone')->nullable();
            $table->text('access_token')->nullable(); // encrypted Meta access token
            $table->text('refresh_token')->nullable(); // encrypted
            $table->timestamp('token_expires_at')->nullable();
            $table->enum('status', ['active', 'inactive', 'revoked'])->default('active');
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('user_id');
            $table->index('meta_ad_account_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_accounts');
    }
};
