<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A shopper's store credit is the sum of their entries, in paise: money given to them is positive, money spent negative.
        Schema::create('credit_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->bigInteger('amount');
            $table->string('reason', 20); // adjust | refund | redeem | release
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code')->nullable(); // the discount code a redemption turned into
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index(['store_id', 'customer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_entries');
    }
};
