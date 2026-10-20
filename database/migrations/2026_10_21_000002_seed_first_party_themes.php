<?php

use App\Packages\FirstPartyThemes;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // The platform's own themes become packages, so everything reads themes from one place.
        app(FirstPartyThemes::class)->sync();
    }

    public function down(): void {}
};
