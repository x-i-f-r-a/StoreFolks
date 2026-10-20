<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The Product reviews app owns these tables; the core never reads them.
        Schema::create('reviews_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->string('title', 120)->nullable();
            $table->text('body')->nullable();
            $table->string('author_name', 80);
            $table->string('author_email')->nullable();
            $table->boolean('verified')->default(false); // came from a real order
            $table->string('status')->default('pending'); // pending | published | hidden | spam
            $table->string('source')->default('storefront'); // storefront | request | import | admin
            $table->text('reply')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->unsignedInteger('helpful_count')->default(0);
            $table->json('photos')->nullable();
            $table->timestamp('reviewed_at')->nullable(); // the date shown; imports keep their original
            $table->timestamps();

            $table->index(['store_id', 'status']);
            $table->index(['product_id', 'status']);
        });

        Schema::create('reviews_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('email');
            $table->string('token', 40)->unique();
            $table->timestamp('send_at');
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['order_id', 'product_id']);
            $table->index(['sent_at', 'send_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews_requests');
        Schema::dropIfExists('reviews_reviews');
    }
};
