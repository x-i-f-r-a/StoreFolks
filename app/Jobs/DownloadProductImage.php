<?php

namespace App\Jobs;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Store;
use App\Support\CurrentStore;
use App\Support\Media;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Fetches a product image from a URL found in an import file and stores it on
 * the media disk. Failures are silent so one dead link never breaks an import.
 */
class DownloadProductImage implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(
        public int $storeId,
        public int $productId,
        public string $url,
        public int $position,
        public ?string $alt = null,
    ) {}

    public function handle(): void
    {
        $store = Store::find($this->storeId);

        if (! $store || ! $this->isSafeUrl($this->url)) {
            return;
        }

        app(CurrentStore::class)->set($store);
        $product = Product::find($this->productId);

        if (! $product) {
            return;
        }

        $response = Http::timeout(15)->withoutRedirecting()->accept('image/*')->get($this->url);

        // Follow a single redirect manually so the target is re-checked.
        if ($response->redirect() && ($next = $response->header('Location')) && $this->isSafeUrl($next)) {
            $response = Http::timeout(15)->withoutRedirecting()->accept('image/*')->get($next);
        }

        if (! $response->successful() || strlen($response->body()) > 5 * 1024 * 1024) {
            return;
        }

        $extension = match (strtolower(explode(';', (string) $response->header('Content-Type'))[0])) {
            'image/jpeg', 'image/jpg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            default => null,
        };

        if (! $extension) {
            return;
        }

        $path = "stores/{$this->storeId}/products/".Str::random(40).'.'.$extension;
        Media::disk()->put($path, $response->body());

        ProductImage::create([
            'store_id' => $this->storeId,
            'product_id' => $product->id,
            'path' => $path,
            'alt' => $this->alt,
            'position' => $this->position,
        ]);
    }

    /**
     * Only public http(s) hosts. Blocks localhost and private ranges so an
     * import file cannot make the server fetch internal addresses (SSRF).
     */
    private function isSafeUrl(string $url): bool
    {
        $parts = parse_url($url);

        if (! $parts || ! in_array($parts['scheme'] ?? '', ['http', 'https'], true) || empty($parts['host'])) {
            return false;
        }

        $host = $parts['host'];
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);

        if ($ips === []) {
            return false;
        }

        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }

        return true;
    }
}
