<?php

namespace App\Modules\Attendance\Actions;

use App\Modules\Profiling\ChildPhotoStorage;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class AttendanceProof
{
    // Uses the same private media disk as child photos.
    public function __construct(private ChildPhotoStorage $media) {}

    // Validates the format and configured size of a supplied proof image.
    public static function rules(): array
    {
        return ['nullable', 'image', 'mimetypes:image/jpeg,image/png', 'extensions:jpg,jpeg,png',
            'max:'.config('kidlink.attendance.proof_max_kb')];
    }

    // Stages uploads once and removes them if validation or the database write fails.
    public function withUploads(array $uploads, Closure $persist): mixed
    {
        $paths = [];
        try {
            foreach ($uploads as $key => $upload) {
                $paths[$key] = $this->store($upload);
            }

            return $persist($paths);
        } catch (Throwable $exception) {
            $this->remove(array_values($paths));
            throw $exception;
        }
    }

    // Deletes only proofs detached from unpublished drafts.
    public function remove(array $paths): void
    {
        if ($paths !== []) {
            $this->media->disk()->delete($paths);
        }
    }

    // Stores an image using a generated private path and a validated extension.
    private function store(UploadedFile $upload): string
    {
        $extension = $upload->getMimeType() === 'image/png' ? 'png' : 'jpg';
        $path = $this->media->disk()->putFileAs('attendance/proofs', $upload, Str::uuid().'.'.$extension, 'private');

        if ($path === false) {
            throw new RuntimeException('Saving attendance proof failed.');
        }

        return $path;
    }
}
