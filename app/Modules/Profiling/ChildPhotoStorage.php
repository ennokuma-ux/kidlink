<?php

namespace App\Modules\Profiling;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use LogicException;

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
