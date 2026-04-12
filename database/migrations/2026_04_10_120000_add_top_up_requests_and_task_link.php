<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('top_up_requests')) {
            Schema::create('top_up_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->decimal('amount', 14, 2);
                $table->text('notes')->nullable();
                $table->string('payment_method', 64)->nullable();
                $table->string('proof_path', 512)->nullable();
                $table->string('status', 32)->default('pending');
                $table->text('reject_reason')->nullable();
                $table->timestamps();
                $table->index(['user_id', 'status']);
            });
        }

        if (Schema::hasTable('tasks') && ! Schema::hasColumn('tasks', 'top_up_request_id')) {
            Schema::table('tasks', function (Blueprint $table) {
                $table->foreignId('top_up_request_id')->nullable()->constrained('top_up_requests')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            if (Schema::hasColumn('tasks', 'top_up_request_id')) {
                $table->dropConstrainedForeignId('top_up_request_id');
            }
        });
        Schema::dropIfExists('top_up_requests');
    }
};
