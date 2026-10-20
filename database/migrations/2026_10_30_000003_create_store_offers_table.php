<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Offers a merchant wants shown on product pages (a bank discount, a UPI cashback, no-cost EMI). Display only: they never change a price.
        Schema::create('store_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 12); // bank | upi | emi | coupon | general
            $table->string('title', 80);
            $table->string('text', 240)->nullable();
            $table->string('terms', 500)->nullable();
            $table->string('code', 40)->nullable();
            $table->unsignedBigInteger('min_amount')->nullable(); // paise; shown only when the product costs at least this
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['store_id', 'is_active', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_offers');
    }
};
