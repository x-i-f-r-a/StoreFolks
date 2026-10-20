<?php

use App\Platform\Apps\FirstPartyApps;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        app(FirstPartyApps::class)->sync();
    }

    public function down(): void {}
};
