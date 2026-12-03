<?php

namespace App\Modules\Profiling;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChildPhotoStorage
{
    // Resolves the configured photo disk and rejects destinations exposed by the public web root.
    public function disk(): Filesystem
    {
        $name = trim((string) config('kidlink.media.disk')) ?: 'local';
        $settings = config('filesystems.disks.'.$name, []);
        $root = $this->path($settings['root'] ?? '');
        $publicPaths = [$this->path(public_path()), $this->path(storage_path('app/public'))];

        foreach ($publicPaths as $public) {
            if ($root === $public || str_starts_with($root, $public.'/')) {
                throw new LogicException('The child photo disk points to a public directory.');
            }
        }

        if ($name === 'public' || ($settings['visibility'] ?? null) === 'public') {
            throw new LogicException('The child photo disk must be private.');
        }

        return Storage::disk($name);
    }

    // Streams a private JPEG or PNG with fixed image headers and no browser caching.
    public function image(string $path): ?StreamedResponse
    {
        $disk = $this->disk();
        $stream = $disk->exists($path) ? $disk->readStream($path) : null;

        if (! is_resource($stream)) {
            return null;
        }

        return response()->stream(
            // Closes the private stream after sending the image.
            function () use ($stream): void {
                try {
                    fpassthru($stream);
                } finally {
                    fclose($stream);
                }
            }, headers: [
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
                'Content-Type' => str_ends_with($path, '.png') ? 'image/png' : 'image/jpeg',
            ]);
    }

    // Normalizes an existing local path or its nearest real parent for comparison.
    private function path(string $path): string
    {
        if ($path === '') {
            return '';
        }

        $resolved = realpath($path);
        if ($resolved === false && dirname($path) !== $path && file_exists(dirname($path))) {
            $resolved = realpath(dirname($path)).DIRECTORY_SEPARATOR.basename($path);
        }

        $normalized = rtrim(str_replace('\\', '/', $resolved ?: $path), '/');

        return DIRECTORY_SEPARATOR === '\\' ? strtolower($normalized) : $normalized;
    }
}
