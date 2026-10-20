<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('collections', 'categories');
        Schema::rename('collection_product', 'category_product');

        Schema::table('category_product', function (Blueprint $table) {
            $table->renameColumn('collection_id', 'category_id');
        });
    }

    public function down(): void
    {
        Schema::table('category_product', function (Blueprint $table) {
            $table->renameColumn('category_id', 'collection_id');
        });

        Schema::rename('category_product', 'collection_product');
        Schema::rename('categories', 'collections');
    }
};
