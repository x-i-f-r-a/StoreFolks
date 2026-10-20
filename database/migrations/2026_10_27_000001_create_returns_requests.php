<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The Returns app owns this table; the core never reads it.
        Schema::create('returns_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind'); // refund | replacement
            $table->string('status')->default('requested'); // requested | approved | rejected | received | completed | cancelled
            $table->string('reason', 40);
            $table->text('details')->nullable();
            $table->json('items'); // [{order_item_id, quantity}]
            $table->text('merchant_note')->nullable(); // shown to the shopper with the decision
            $table->foreignId('refund_id')->nullable()->constrained()->nullOnDelete();
            $table->string('replacement_ref')->nullable(); // tracking number or order of the replacement
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['store_id', 'status']);
            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('returns_requests');
    }
};
