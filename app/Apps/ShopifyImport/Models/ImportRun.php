<?php

namespace App\Apps\ShopifyImport\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Model;

class ImportRun extends Model
{
    use BelongsToStore;

    protected $table = 'shopify_import_runs';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['steps' => 'array', 'progress' => 'array', 'warnings' => 'array', 'update_existing' => 'boolean', 'started_at' => 'datetime', 'finished_at' => 'datetime'];
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['queued', 'running'], true);
    }
}
