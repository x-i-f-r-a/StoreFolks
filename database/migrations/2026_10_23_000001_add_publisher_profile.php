<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Developers ask for access with a short profile; the platform team approves them (invite-only to start).
        Schema::table('publishers', function (Blueprint $table) {
            $table->string('website')->nullable()->after('name');
            $table->text('about')->nullable()->after('website');
            $table->timestamp('approved_at')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('publishers', fn (Blueprint $t) => $t->dropColumn(['website', 'about', 'approved_at']));
    }
};
