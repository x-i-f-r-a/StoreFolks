<?php

use App\Packages\FirstPartyBlocks;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        app(FirstPartyBlocks::class)->sync();
    }

    public function down(): void {}
};
