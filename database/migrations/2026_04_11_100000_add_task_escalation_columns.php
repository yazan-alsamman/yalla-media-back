<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            if (! Schema::hasColumn('tasks', 'escalation_level')) {
                $table->unsignedTinyInteger('escalation_level')->default(0)->after('due_date');
            }
            if (! Schema::hasColumn('tasks', 'sla_first_breached_at')) {
                $table->timestamp('sla_first_breached_at')->nullable()->after('escalation_level');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            if (Schema::hasColumn('tasks', 'sla_first_breached_at')) {
                $table->dropColumn('sla_first_breached_at');
            }
            if (Schema::hasColumn('tasks', 'escalation_level')) {
                $table->dropColumn('escalation_level');
            }
        });
    }
};
