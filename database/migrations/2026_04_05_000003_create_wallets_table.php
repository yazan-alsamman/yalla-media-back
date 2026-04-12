<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->decimal('balance', 12, 2)->default(0.00);
            $table->decimal('total_deposited', 12, 2)->default(0.00);
            $table->decimal('total_spent', 12, 2)->default(0.00);
            $table->string('currency', 3)->default('USD');
            $table->boolean('low_balance_notified')->default(false);
            $table->timestamps();

            $table->unique('user_id'); // one wallet per user
            $table->index('balance');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallets');
    }
};
