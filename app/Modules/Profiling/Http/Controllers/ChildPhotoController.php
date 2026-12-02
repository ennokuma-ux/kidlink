<?php

namespace App\Modules\Profiling\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Modules\Profiling\Actions\StoreChildPhoto;
use App\Modules\Profiling\ChildPhotoStorage;
use App\Modules\Profiling\Http\Requests\UploadChildPhotoRequest;
use App\Support\Mascot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ChildPhotoController extends Controller
{
    // Streams the authorized child's photo or their mascot using private cache controls.
    public function show(Student $student, ChildPhotoStorage $storage): Response
    {
        $headers = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];
        if ($student->photo_path !== null) {
            $disk = $storage->disk();
            $stream = $disk->exists($student->photo_path) ? $disk->readStream($student->photo_path) : null;
            if (is_resource($stream)) {
                $headers['Content-Type'] = str_ends_with($student->photo_path, '.png') ? 'image/png' : 'image/jpeg';

                return response()->stream(function () use ($stream): void {
                    try {
                        fpassthru($stream);
                    } finally {
                        fclose($stream);
                    }
                }, headers: $headers);
            }
        }

        return response()->file(public_path(Mascot::path(Mascot::forSex($student->sex), 'main')), $headers)->setPrivate();
    }

    // Stores the validated upload and the logged-in staff member's consent attestation.
    public function store(UploadChildPhotoRequest $request, Student $student, StoreChildPhoto $photos): RedirectResponse
    {
        $photos->execute($student, $request->user(), $request->file('photo'));

        return to_route('children.edit', $student)->with('success', __('profiling.photo_saved'));
    }

    // Removes the photo and its corresponding consent information.
    public function destroy(Request $request, Student $student, StoreChildPhoto $photos): RedirectResponse
    {
        $photos->remove($student, $request->user());

        return to_route('children.edit', $student)->with('success', __('profiling.photo_removed'));
    }
}
