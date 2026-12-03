<?php

namespace App\Modules\Profiling\Actions;

use App\Models\Student;
use App\Models\User;
use App\Modules\Profiling\ChildPhotoStorage;
use App\Modules\Profiling\PhotoMetadata;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class StoreChildPhoto
{
    // Receives the private filesystem used for child photos.
    public function __construct(private ChildPhotoStorage $storage, private PhotoMetadata $metadata) {}

    // Persists a clean square image and replaces the previous file after the profile is saved.
    public function execute(Student $student, User $actor, UploadedFile $upload): void
    {
        $path = $this->prepare($student, $upload);
        $disk = $this->storage->disk();

        try {
            $previous = $this->swap($student, $path, $actor);
        } catch (Throwable $exception) {
            $disk->delete($path);
            throw $exception;
        }

        if ($previous !== null) {
            $disk->delete($previous);
        }
    }

    // Stores a cleaned image privately without changing the child's active photo.
    public function prepare(Student $student, UploadedFile $upload): string
    {
        $file = $upload->getPathname();
        $limit = config('kidlink.media.max_source_dimension');
        $info = @getimagesize($file);

        if ($upload->getSize() > config('kidlink.media.max_upload_kb') * 1024
            || $info === false || min($info[0], $info[1]) < 1 || max($info[0], $info[1]) > $limit
            || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            throw ValidationException::withMessages(['photo' => __('profiling.errors.photo_dimensions', ['limit' => $limit])]);
        }

        [$width, $height, $type] = $info;
        $png = $type === IMAGETYPE_PNG;
        $contents = $this->canResize()
            ? $this->square($file, $width, $height, $png)
            : $this->metadata->strip(file_get_contents($file) ?: '', $type);
        $extension = $png ? 'png' : 'jpg';
        $path = 'children/photos/'.$student->id.'/'.Str::uuid().'.'.$extension;

        if (! $this->storage->disk()->put($path, $contents, 'private')) {
            throw new RuntimeException('Saving the child photo failed.');
        }

        return $path;
    }

    // Clears the stored photo and consent before deleting the previous file.
    public function remove(Student $student, User $actor): void
    {
        $disk = $this->storage->disk();
        $previous = $this->swap($student, null, $actor);

        if ($previous !== null) {
            $disk->delete($previous);
        }
    }

    // Locks the child while replacing the image pointer and associated consent details.
    private function swap(Student $student, ?string $path, User $actor): ?string
    {
        return DB::transaction(function () use ($student, $path, $actor): ?string {
            $writable = Student::query()->lockForUpdate()->findOrFail($student->id);
            Gate::forUser($actor)->authorize('update', $writable);
            $previous = $writable->photo_path;
            $writable->update([
                'photo_path' => $path,
                'photo_consent_at' => $path !== null ? now() : null,
                'photo_consent_by' => $path !== null ? $actor->id : null,
            ]);

            return $previous;
        });
    }

    // Checks whether the configured PHP runtime can resize uploaded photos.
    public function canResize(): bool
    {
        return extension_loaded('gd') && function_exists('imagecreatefromjpeg') && function_exists('imagecreatefrompng');
    }

    // Copies the center of the decoded image to a square canvas.
    private function square(string $path, int $width, int $height, bool $png): string
    {
        $source = $png ? @imagecreatefrompng($path) : @imagecreatefromjpeg($path);
        if ($source === false) {
            throw ValidationException::withMessages(['photo' => __('profiling.errors.photo_invalid')]);
        }

        $size = config('kidlink.media.photo_size');
        $canvas = imagecreatetruecolor($size, $size);
        if ($png) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
        }
        $side = min($width, $height);
        imagecopyresampled($canvas, $source, 0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2), $size, $size, $side, $side);

        return $this->encode($canvas, $png);
    }

    // Re-encodes only canvas pixels, excluding the original image metadata.
    private function encode(GdImage $canvas, bool $png): string
    {
        ob_start();
        try {
            $written = $png ? imagepng($canvas) : imagejpeg($canvas, null, config('kidlink.media.jpeg_quality'));
            $contents = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        if (! $written || $contents === false || $contents === '') {
            throw ValidationException::withMessages(['photo' => __('profiling.errors.photo_invalid')]);
        }

        return $contents;
    }
}
