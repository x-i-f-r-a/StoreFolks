<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('status')->default('active');
            $table->string('currency', 3)->default('INR');
            $table->string('timezone')->default('Asia/Kolkata');

            // Onboarding answers
            $table->string('selling_stage')->nullable();
            $table->string('category')->nullable();
            $table->string('revenue_band')->nullable();

            // Business details
            $table->string('phone', 20)->nullable();
            $table->string('legal_name')->nullable();
            $table->string('gstin', 15)->nullable();
            $table->string('address_line')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('pincode', 6)->nullable();

            $table->timestamp('onboarded_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stores');
    }
};
