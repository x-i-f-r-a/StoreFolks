<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What a store pays the platform. The merchant's own sales never touch this: it is only the plan.
        Schema::create('store_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('plan')->nullable(); // starter | growth | pro
            $table->string('period')->nullable(); // monthly | yearly
            $table->string('status')->default('trialing'); // trialing | pending | active | past_due | cancelled | expired
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('current_period_end')->nullable();
            $table->string('razorpay_subscription_id')->nullable()->index();
            $table->boolean('cancel_at_period_end')->default(false);
            $table->string('last_event')->nullable();
            $table->timestamp('last_event_at')->nullable();
            $table->timestamps();
        });

        // Razorpay plans we have created, so a price is made once and reused.
        Schema::create('billing_plan_ids', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique(); // plan.period.amount
            $table->string('razorpay_plan_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_plan_ids');
        Schema::dropIfExists('store_subscriptions');
    }
};
