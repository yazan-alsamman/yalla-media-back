<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('employee_type', ['campaign_linking', 'campaign_uploading', 'accounting'])
                  ->nullable()
                  ->after('status')
                  ->comment('Only for employee role users');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('employee_type');
        });
    }
};
