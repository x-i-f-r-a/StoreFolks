<?php

namespace App\Apps\Reviews\Models;

use App\Models\Concerns\BelongsToStore;
use App\Models\Product;
use App\Support\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    use BelongsToStore;

    protected $table = 'reviews_reviews';

    protected $guarded = [];

    public const STATUSES = ['pending', 'published', 'hidden', 'spam'];

    protected function casts(): array
    {
        return ['verified' => 'boolean', 'photos' => 'array', 'replied_at' => 'datetime', 'reviewed_at' => 'datetime'];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return array<int, string> Photo addresses. */
    public function photoUrls(): array
    {
        return array_values(array_filter(array_map(fn ($p) => Media::url($p), $this->photos ?? [])));
    }

    /** What shoppers see: first name and last initial only, never an email. */
    public function displayName(): string
    {
        $parts = preg_split('/\s+/', trim($this->author_name)) ?: [];

        return count($parts) > 1 ? $parts[0].' '.mb_strtoupper(mb_substr(end($parts), 0, 1)).'.' : ($parts[0] ?? 'Customer');
    }
}
