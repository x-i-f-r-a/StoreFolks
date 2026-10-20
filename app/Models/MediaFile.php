<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use App\Support\Media;
use Illuminate\Database\Eloquent\Model;

class MediaFile extends Model
{
    use BelongsToStore;

    protected $guarded = [];

    protected $appends = ['url'];

    public function getUrlAttribute(): ?string
    {
        return Media::url($this->path);
    }
}
