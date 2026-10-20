<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One kitchen ticket per food order. The stage is what the kitchen board and the customer's order page show.
        Schema::create('restaurant_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('type', 12);
            $table->string('table_name', 12)->nullable();
            $table->string('stage', 12)->default('new');
            $table->timestamp('preparing_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('done_at')->nullable();
            $table->timestamps();

            $table->index(['store_id', 'stage']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_tickets');
    }
};
