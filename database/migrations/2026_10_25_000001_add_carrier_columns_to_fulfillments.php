<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fulfillments', function (Blueprint $table) {
            // Set when a shipping app booked the shipment: which one, the carrier's own id, the label, and how delivery is going.
            $table->string('carrier')->nullable()->index();
            $table->string('shipment_ref')->nullable();
            $table->string('label_url', 500)->nullable();
            $table->string('delivery_status')->nullable(); // in_transit | out_for_delivery | delivered | returned
            $table->string('delivery_note')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('tracked_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('fulfillments', function (Blueprint $table) {
            $table->dropIndex(['carrier']);
            $table->dropColumn(['carrier', 'shipment_ref', 'label_url', 'delivery_status', 'delivery_note', 'delivered_at', 'tracked_at']);
        });
    }
};
