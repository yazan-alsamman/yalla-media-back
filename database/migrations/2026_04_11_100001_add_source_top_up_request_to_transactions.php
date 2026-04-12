<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (! Schema::hasColumn('transactions', 'source_top_up_request_id')) {
                $table->foreignId('source_top_up_request_id')
                    ->nullable()
                    ->after('reference_id')
                    ->constrained('top_up_requests')
                    ->nullOnDelete();
                $table->unique('source_top_up_request_id', 'transactions_source_top_up_unique');
            }
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (Schema::hasColumn('transactions', 'source_top_up_request_id')) {
                $table->dropUnique('transactions_source_top_up_unique');
                $table->dropConstrainedForeignId('source_top_up_request_id');
            }
        });
    }
};
