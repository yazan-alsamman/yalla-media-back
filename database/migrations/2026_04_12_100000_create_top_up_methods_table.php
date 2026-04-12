<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('top_up_methods')) {
            Schema::create('top_up_methods', function (Blueprint $table) {
                $table->id();
                $table->string('code', 64)->unique();
                $table->string('name');
                $table->text('description')->nullable();
                $table->text('instructions')->nullable();
                $table->string('transfer_hint', 500)->nullable();
                $table->boolean('requires_proof')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('top_up_requests') && ! Schema::hasColumn('top_up_requests', 'top_up_method_id')) {
            Schema::table('top_up_requests', function (Blueprint $table) {
                $table->foreignId('top_up_method_id')
                    ->nullable()
                    ->after('payment_method')
                    ->constrained('top_up_methods')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('top_up_methods') && DB::table('top_up_methods')->count() === 0) {
            $now = now();
            DB::table('top_up_methods')->insert([
                [
                    'code' => 'syriatel',
                    'name' => 'سيرياتيل كاش',
                    'description' => 'تحويل عبر تطبيق أو وكيل سيرياتيل كاش',
                    'instructions' => 'قم بتحويل المبلغ إلى الرقم أدناه واحتفظ بصورة الإيصال.',
                    'transfer_hint' => '0987654321',
                    'requires_proof' => true,
                    'sort_order' => 10,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'code' => 'mtn',
                    'name' => 'MTN كاش',
                    'description' => 'تحويل عبر تطبيق أو وكيل MTN كاش',
                    'instructions' => 'قم بتحويل المبلغ إلى الرقم أدناه واحتفظ بصورة الإيصال.',
                    'transfer_hint' => '0987654321',
                    'requires_proof' => true,
                    'sort_order' => 20,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'code' => 'shamcash',
                    'name' => 'شام كاش',
                    'description' => 'الدفع عبر تطبيق شام كاش',
                    'instructions' => 'استخدم كود الدفع أو امسح الرمز، ثم ارفع صورة الإيصال إن لزم.',
                    'transfer_hint' => 'c7cdcfbd37bcd4b73465fb35af7e454c',
                    'requires_proof' => true,
                    'sort_order' => 30,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('top_up_requests') && Schema::hasColumn('top_up_requests', 'top_up_method_id')) {
            Schema::table('top_up_requests', function (Blueprint $table) {
                $table->dropConstrainedForeignId('top_up_method_id');
            });
        }
        Schema::dropIfExists('top_up_methods');
    }
};
