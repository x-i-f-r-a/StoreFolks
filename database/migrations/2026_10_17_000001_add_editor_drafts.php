<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Theme edits are drafts until the merchant presses Publish, like page content.
        Schema::table('store_themes', function (Blueprint $table) {
            $table->json('draft_tokens')->nullable()->after('regions');
            $table->json('draft_regions')->nullable()->after('draft_tokens');
        });

        // A version also remembers the theme it was published with, so restore is complete.
        Schema::table('page_versions', function (Blueprint $table) {
            $table->json('theme')->nullable()->after('schema');
        });
    }

    public function down(): void
    {
        Schema::table('page_versions', fn (Blueprint $t) => $t->dropColumn('theme'));
        Schema::table('store_themes', fn (Blueprint $t) => $t->dropColumn(['draft_tokens', 'draft_regions']));
    }
};
