<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'customer_tier')) {
                $table->string('customer_tier', 16)->nullable()->after('status');
            }
        });

        if (! Schema::hasTable('subscription_requests')) {
            Schema::create('subscription_requests', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email');
                $table->string('phone', 64)->nullable();
                $table->text('notes')->nullable();
                $table->string('status', 32)->default('pending');
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->text('reject_reason')->nullable();
                $table->timestamps();
                $table->index(['status', 'created_at']);
            });
        }

        if (! Schema::hasTable('workflow_definitions')) {
            Schema::create('workflow_definitions', function (Blueprint $table) {
                $table->id();
                $table->string('key', 64)->unique();
                $table->unsignedSmallInteger('version')->default(1);
                $table->string('name', 128);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('workflow_stages')) {
            Schema::create('workflow_stages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('workflow_definition_id')->constrained('workflow_definitions')->cascadeOnDelete();
                $table->unsignedSmallInteger('sort_order');
                $table->string('stage_key', 64);
                $table->string('name_ar', 255);
                $table->string('task_type', 64);
                $table->string('assignee_role', 64)->nullable();
                $table->string('assignee_employee_type', 64)->nullable();
                $table->timestamps();
                $table->unique(['workflow_definition_id', 'stage_key']);
            });
        }

        if (! Schema::hasTable('workflow_instances')) {
            Schema::create('workflow_instances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('workflow_definition_id')->constrained('workflow_definitions')->cascadeOnDelete();
                $table->nullableMorphs('subject');
                $table->foreignId('current_stage_id')->nullable()->constrained('workflow_stages')->nullOnDelete();
                $table->string('status', 32)->default('active');
                $table->timestamps();
                $table->index(['status', 'created_at']);
            });
        }

        if (! Schema::hasTable('workflow_history')) {
            Schema::create('workflow_history', function (Blueprint $table) {
                $table->id();
                $table->foreignId('workflow_instance_id')->constrained('workflow_instances')->cascadeOnDelete();
                $table->foreignId('from_stage_id')->nullable()->constrained('workflow_stages')->nullOnDelete();
                $table->foreignId('to_stage_id')->nullable()->constrained('workflow_stages')->nullOnDelete();
                $table->foreignId('task_id')->nullable()->constrained('tasks')->nullOnDelete();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->index(['workflow_instance_id', 'created_at']);
            });
        }

        if (! Schema::hasTable('daily_report_snapshots')) {
            Schema::create('daily_report_snapshots', function (Blueprint $table) {
                $table->id();
                $table->date('report_date')->unique();
                $table->json('payload');
                $table->timestamps();
            });
        }

        Schema::table('tasks', function (Blueprint $table) {
            if (! Schema::hasColumn('tasks', 'workflow_instance_id')) {
                $table->foreignId('workflow_instance_id')->nullable()->after('top_up_request_id')
                    ->constrained('workflow_instances')->nullOnDelete();
            }
            if (! Schema::hasColumn('tasks', 'workflow_stage_id')) {
                $table->foreignId('workflow_stage_id')->nullable()->after('workflow_instance_id')
                    ->constrained('workflow_stages')->nullOnDelete();
            }
            if (! Schema::hasColumn('tasks', 'subscription_request_id')) {
                $table->foreignId('subscription_request_id')->nullable()->after('workflow_stage_id')
                    ->constrained('subscription_requests')->nullOnDelete();
            }
            if (! Schema::hasColumn('tasks', 'priority_source')) {
                $table->string('priority_source', 16)->nullable()->after('priority');
            }
            if (! Schema::hasColumn('tasks', 'priority_set_by')) {
                $table->foreignId('priority_set_by')->nullable()->after('priority_source')
                    ->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('tasks', 'priority_locked_at')) {
                $table->timestamp('priority_locked_at')->nullable()->after('priority_set_by');
            }
        });

        // Expand tasks.type enum (MySQL)
        DB::statement("ALTER TABLE tasks MODIFY type ENUM(
            'campaign_linking',
            'campaign_uploading',
            'accounting',
            'campaign_tracking',
            'top_up_review',
            'subscription_intake',
            'account_provisioning'
        ) NOT NULL");
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            if (Schema::hasColumn('tasks', 'workflow_instance_id')) {
                $table->dropConstrainedForeignId('workflow_instance_id');
            }
            if (Schema::hasColumn('tasks', 'workflow_stage_id')) {
                $table->dropConstrainedForeignId('workflow_stage_id');
            }
            if (Schema::hasColumn('tasks', 'subscription_request_id')) {
                $table->dropConstrainedForeignId('subscription_request_id');
            }
            if (Schema::hasColumn('tasks', 'priority_set_by')) {
                $table->dropConstrainedForeignId('priority_set_by');
            }
            foreach (['priority_locked_at', 'priority_source'] as $col) {
                if (Schema::hasColumn('tasks', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('workflow_history');
        Schema::dropIfExists('workflow_instances');
        Schema::dropIfExists('workflow_stages');
        Schema::dropIfExists('workflow_definitions');
        Schema::dropIfExists('daily_report_snapshots');
        Schema::dropIfExists('subscription_requests');

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'customer_tier')) {
                $table->dropColumn('customer_tier');
            }
        });

        DB::statement("ALTER TABLE tasks MODIFY type ENUM(
            'campaign_linking',
            'campaign_uploading',
            'accounting',
            'campaign_tracking',
            'top_up_review'
        ) NOT NULL");
    }
};
