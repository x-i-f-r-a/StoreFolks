<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Model;

class StoreTheme extends Model
{
    use BelongsToStore;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['tokens' => 'array', 'regions' => 'array', 'draft_tokens' => 'array', 'draft_regions' => 'array'];
    }
}
