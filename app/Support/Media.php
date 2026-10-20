<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Single entry point for merchant file uploads. The disk comes from config so
 * moving from local public storage to Cloudflare R2 is an env change.
 */
class Media
{
    public static function disk(): Filesystem
    {
        return Storage::disk(config('storefolks.media_disk'));
    }

    public static function store(UploadedFile $file, string $directory): string
    {
        return (string) $file->store($directory, config('storefolks.media_disk'));
    }

    public static function url(?string $path): ?string
    {
        return $path ? static::disk()->url($path) : null;
    }

    public static function delete(?string $path): void
    {
        if ($path) {
            static::disk()->delete($path);
        }
    }
}
