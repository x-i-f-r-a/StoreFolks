<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // The payment provider's own id for this order's payment, and the id of the payment itself (needed to refund).
            $table->string('payment_reference')->nullable()->index();
            $table->string('payment_txn')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['payment_reference']);
            $table->dropColumn(['payment_reference', 'payment_txn']);
        });
    }
};
