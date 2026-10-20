<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Owned by the Shopify import app: one row per migration run, so progress can be shown and a failure explained.
        Schema::create('shopify_import_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('queued'); // queued | running | done | failed
            $table->json('steps'); // ["products", "customers", "orders"]
            $table->boolean('update_existing')->default(false);
            $table->json('progress')->nullable(); // step => {created, updated, skipped, seen}
            $table->json('warnings')->nullable();
            $table->string('current')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        // An imported order remembers where it came from, so running the import again never duplicates it.
        Schema::table('orders', function (Blueprint $table) {
            $table->string('import_ref')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['import_ref']);
            $table->dropColumn('import_ref');
        });
        Schema::dropIfExists('shopify_import_runs');
    }
};
