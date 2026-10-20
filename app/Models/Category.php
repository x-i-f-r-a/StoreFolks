<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use App\Support\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Category extends Model
{
    use BelongsToStore;

    protected $table = 'categories';

    protected $guarded = [];

    protected $appends = ['image_url'];

    protected function casts(): array
    {
        return ['is_visible' => 'boolean'];
    }

    public function getImageUrlAttribute(): ?string
    {
        return Media::url($this->image_path);
    }

    /** @return BelongsToMany<Product, $this> */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'category_product', 'category_id', 'product_id')->withPivot('position');
    }
}
