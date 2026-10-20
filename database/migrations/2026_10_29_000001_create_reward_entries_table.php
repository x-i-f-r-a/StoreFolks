<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A shopper's reward coins are the sum of their entries: earned and bonus coins are positive, spent and reversed ones negative.
        Schema::create('reward_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->integer('points');
            $table->string('reason', 20); // order | signup | redeem | release | reversal | adjust
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code')->nullable(); // the discount code a redemption turned into
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index(['store_id', 'customer_id']);
            $table->index(['store_id', 'order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reward_entries');
    }
};
