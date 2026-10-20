<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Owned by the StoreFolks Pay app. Holds only the sub-merchant id and its status: the business, PAN and
        // bank details go straight to Cashfree and are never kept here.
        Schema::create('storefolks_pay_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('merchant_id', 40)->unique();
            $table->string('onboarding_status')->default('CREATED'); // CREATED | ACTIVE | REJECTED | SUSPENDED
            $table->string('kyc_status')->default('MIN_KYC_PENDING'); // MIN_KYC_PENDING | SUBMITTED | APPROVED | REJECTED
            $table->boolean('email_verified')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('storefolks_pay_accounts');
    }
};
