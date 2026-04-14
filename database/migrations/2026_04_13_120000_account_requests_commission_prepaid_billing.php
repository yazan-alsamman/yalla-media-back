<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('account_requests')) {
            Schema::create('account_requests', function (Blueprint $table) {
                $table->id();
                $table->string('full_name');
                $table->string('whatsapp', 64);
                $table->string('status', 32)->default('pending'); // pending, accepted, rejected
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('reject_reason')->nullable();
                $table->timestamps();
                $table->index(['status', 'created_at']);
            });
        }

        Schema::table('tasks', function (Blueprint $table) {
            if (! Schema::hasColumn('tasks', 'account_request_id')) {
                $table->foreignId('account_request_id')->nullable()->constrained('account_requests')->nullOnDelete();
            }
        });

        Schema::table('campaigns', function (Blueprint $table) {
            if (! Schema::hasColumn('campaigns', 'commission_amount')) {
                $table->decimal('commission_amount', 12, 2)->nullable()->after('budget');
            }
            if (! Schema::hasColumn('campaigns', 'total_amount')) {
                $table->decimal('total_amount', 12, 2)->nullable()->after('commission_amount');
            }
            if (! Schema::hasColumn('campaigns', 'billing_prepaid_at')) {
                $table->timestamp('billing_prepaid_at')->nullable()->after('last_synced_at');
            }
        });

        Schema::table('invoices', function (Blueprint $table) {
            if (! Schema::hasColumn('invoices', 'base_amount')) {
                $table->decimal('base_amount', 12, 2)->nullable()->after('amount');
            }
            if (! Schema::hasColumn('invoices', 'commission_amount')) {
                $table->decimal('commission_amount', 12, 2)->nullable()->after('base_amount');
            }
        });

        Schema::table('notifications', function (Blueprint $table) {
            if (! Schema::hasColumn('notifications', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('read_at');
                $table->index(['user_id', 'is_active']);
            }
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            if (Schema::hasColumn('notifications', 'is_active')) {
                $table->dropIndex(['user_id', 'is_active']);
                $table->dropColumn('is_active');
            }
        });

        Schema::table('invoices', function (Blueprint $table) {
            if (Schema::hasColumn('invoices', 'commission_amount')) {
                $table->dropColumn('commission_amount');
            }
            if (Schema::hasColumn('invoices', 'base_amount')) {
                $table->dropColumn('base_amount');
            }
        });

        Schema::table('campaigns', function (Blueprint $table) {
            if (Schema::hasColumn('campaigns', 'billing_prepaid_at')) {
                $table->dropColumn('billing_prepaid_at');
            }
            if (Schema::hasColumn('campaigns', 'total_amount')) {
                $table->dropColumn('total_amount');
            }
            if (Schema::hasColumn('campaigns', 'commission_amount')) {
                $table->dropColumn('commission_amount');
            }
        });

        Schema::table('tasks', function (Blueprint $table) {
            if (Schema::hasColumn('tasks', 'account_request_id')) {
                $table->dropConstrainedForeignId('account_request_id');
            }
        });

        Schema::dropIfExists('account_requests');
    }
};
