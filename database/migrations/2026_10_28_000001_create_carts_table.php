<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per shopper's cart, kept up to date as they shop. It is what "abandoned checkouts" and cart reports read.
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('token', 40);
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 20)->nullable();
            $table->json('items');
            $table->unsignedInteger('item_count')->default(0);
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->timestamp('checkout_started_at')->nullable();
            $table->timestamp('last_activity_at');
            $table->foreignId('converted_order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->timestamp('recovered_at')->nullable();
            $table->timestamps();

            $table->unique(['store_id', 'token']);
            $table->index(['store_id', 'last_activity_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carts');
    }
};
