<?php

namespace Tests\Feature;

use App\Support\Mascot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\CreatesPhaseThreeFixtures;
use Tests\TestCase;

class ChildPhotoTest extends TestCase
{
    use CreatesPhaseThreeFixtures;
    use RefreshDatabase;

    // Uses GD fixtures and a private fake disk for the photo scenarios.
    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('gd')) {
            $this->markTestSkipped('GD is required for the child photo fixtures.');
        }

        config(['kidlink.media.disk' => 'local', 'kidlink.media.photo_size' => 32]);
        Storage::fake('local');
    }

    // Crops the middle of the image, resizes it and records the consent attestation.
    public function test_upload_crops_the_photo_and_records_consent(): void
    {
        $staff = $this->account('teacher');
        $child = $this->child($staff);
        $source = imagecreatetruecolor(80, 40);
        imagefill($source, 0, 0, imagecolorallocate($source, 0, 0, 255));
        imagefilledrectangle($source, 20, 0, 59, 39, imagecolorallocate($source, 0, 255, 0));
        ob_start();
        imagepng($source);
        $upload = UploadedFile::fake()->createWithContent('child.png', ob_get_clean());

        $this->actingAs($staff)->post(route('children.photo.store', $child), ['photo' => $upload, 'guardian_consent' => '1'])
            ->assertRedirect(route('children.edit', $child))->assertSessionHasNoErrors();

        $child->refresh();
        $this->assertSame($staff->id, (int) $child->photo_consent_by);
        $this->assertNotNull($child->photo_consent_at);
        Storage::disk('local')->assertExists($child->photo_path);
        $saved = imagecreatefromstring(Storage::disk('local')->get($child->photo_path));
        $this->assertSame([32, 32], [imagesx($saved), imagesy($saved)]);
        $this->assertSame(0x00ff00, imagecolorat($saved, 0, 0));
        $this->assertSame(0x00ff00, imagecolorat($saved, 31, 31));
    }

    // Rejects unsupported images, oversized files, and uploads without consent.
    public function test_upload_validation_does_not_write_a_photo(): void
    {
        $worker = $this->account('teacher');
        $child = $this->child($worker);
        $upload = route('children.photo.store', $child);

        $this->actingAs($worker)->post($upload, [
            'photo' => UploadedFile::fake()->create('child.gif', 20, 'image/gif'), 'guardian_consent' => '1',
        ])->assertSessionHasErrors('photo');
        $this->post($upload, [
            'photo' => UploadedFile::fake()->image('large.jpg')->size(config('kidlink.media.max_upload_kb') + 1), 'guardian_consent' => '1',
        ])->assertSessionHasErrors('photo');
        $this->post($upload, ['photo' => UploadedFile::fake()->image('child.jpg')])
            ->assertSessionHasErrors('guardian_consent');

        $this->assertNull($child->fresh()->photo_path);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    // Accepts a 5 MB JPEG and rejects an 11 MB JPEG through application validation.
    public function test_default_photo_limit_accepts_five_mb_and_rejects_eleven_mb(): void
    {
        $worker = $this->account('teacher');
        $child = $this->child($worker);
        $form = route('children.edit', $child);
        $upload = route('children.photo.store', $child);

        $this->actingAs($worker)->post($upload, [
            'photo' => UploadedFile::fake()->image('child.jpg')->size(5 * 1024), 'guardian_consent' => '1',
        ])->assertRedirect($form)->assertSessionHasNoErrors();
        $savedPath = $child->fresh()->photo_path;
        Storage::disk('local')->assertExists($savedPath);

        $this->from($form)->post($upload, [
            'photo' => UploadedFile::fake()->image('large.jpg')->size(11 * 1024), 'guardian_consent' => '1',
        ])->assertRedirect($form)->assertSessionHasErrors([
            'photo' => __('validation.max.file', ['attribute' => __('profiling.photo'), 'max' => 10240]),
        ]);
        $this->assertSame($savedPath, $child->fresh()->photo_path);
    }

    // Shows the default photo limit in megabytes to staff and linked guardians.
    public function test_photo_forms_show_the_upload_limit_in_megabytes(): void
    {
        $worker = $this->account('teacher');
        $parent = $this->account('parent');
        $child = $this->child($worker);
        $this->linkGuardian($child, $parent);
        $help = 'Choose a JPEG or PNG file up to 10 MB.';

        $this->actingAs($worker)->get(route('children.edit', $child))->assertOk()->assertSeeText($help);
        $this->actingAs($parent)->get(route('parent.children.show', $child))->assertOk()->assertSeeText($help);
    }

    // Deletes the previous file on replacement and clears both consent fields on removal.
    public function test_replacing_and_removing_delete_the_previous_file(): void
    {
        $admin = $this->account('super_admin');
        $child = $this->child();
        $upload = route('children.photo.store', $child);

        $this->actingAs($admin)->post($upload, ['photo' => UploadedFile::fake()->image('old.jpg'), 'guardian_consent' => '1'])
            ->assertSessionHasNoErrors();
        $old = $child->fresh()->photo_path;
        $this->post($upload, ['photo' => UploadedFile::fake()->image('new.png'), 'guardian_consent' => '1'])
            ->assertSessionHasNoErrors();
        $new = $child->fresh()->photo_path;
        Storage::disk('local')->assertMissing($old);
        Storage::disk('local')->assertExists($new);

        $this->delete(route('children.photo.destroy', $child))->assertRedirect(route('children.edit', $child));
        Storage::disk('local')->assertMissing($new);
        $this->assertSame(
            ['photo_path' => null, 'photo_consent_at' => null, 'photo_consent_by' => null],
            $child->fresh()->only(['photo_path', 'photo_consent_at', 'photo_consent_by']),
        );
    }

    // Confirms a supplied EXIF segment and JPEG comment disappear from the saved image.
    public function test_jpeg_exif_and_comment_metadata_are_stripped(): void
    {
        $admin = $this->account('super_admin');
        $child = $this->child();
        $original = UploadedFile::fake()->image('child.jpg', 60, 45);
        $jpeg = file_get_contents($original->getPathname());
        $tiff = "II\x2a\x00".pack('V', 8).pack('v', 1).pack('vvVvvV', 0x0112, 3, 1, 6, 0, 0);
        $exif = "Exif\x00\x00".$tiff;
        $comment = 'KidLink metadata fixture';
        $bytes = substr($jpeg, 0, 2)."\xff\xe1".pack('n', strlen($exif) + 2).$exif
            ."\xff\xfe".pack('n', strlen($comment) + 2).$comment.substr($jpeg, 2);
        $this->assertStringContainsString($exif, $bytes);

        $this->actingAs($admin)->post(route('children.photo.store', $child), [
            'photo' => UploadedFile::fake()->createWithContent('child.jpg', $bytes), 'guardian_consent' => '1',
        ])->assertSessionHasNoErrors();

        $saved = Storage::disk('local')->get($child->fresh()->photo_path);
        $this->assertStringNotContainsString("Exif\x00\x00", $saved);
        $this->assertStringNotContainsString($comment, $saved);
        $this->assertSame(IMAGETYPE_JPEG, getimagesizefromstring($saved)[2]);
    }

    // Streams the photo privately to assigned staff, any linked parent, and the child's login.
    public function test_photo_is_visible_only_to_the_permitted_viewers(): void
    {
        $teacher = $this->account('teacher');
        $teacherB = $this->account('teacher');
        $admin = $this->account('super_admin');
        $parent = $this->account('parent');
        $parentB = $this->account('parent');
        $childLogin = $this->account('student');
        $child = $this->child($teacher, $childLogin);
        $this->linkGuardian($child, $parent);
        $this->linkGuardian($child, $parentB);
        $url = route('children.photo', $child);

        $this->get($url)->assertForbidden();
        $this->actingAs($teacher)->post(route('children.photo.store', $child), [
            'photo' => UploadedFile::fake()->image('secret.png'), 'guardian_consent' => '1',
        ])->assertSessionHasNoErrors();
        $contents = Storage::disk('local')->get($child->fresh()->photo_path);

        foreach ([$teacher, $admin, $parent, $parentB, $childLogin] as $allowed) {
            $response = $this->actingAs($allowed)->get($url)->assertOk()
                ->assertHeader('Cache-Control', 'no-store, private')->assertHeader('Content-Type', 'image/png');
            $this->assertSame($contents, $response->streamedContent());
        }

        foreach ([$teacherB, $this->account('parent'), $this->account('student')] as $denied) {
            $this->actingAs($denied)->get($url)->assertForbidden();
            $this->post(route('children.photo.store', $child), [])->assertForbidden();
            $this->delete(route('children.photo.destroy', $child))->assertForbidden();
        }
    }

    // Shows the chosen child's mascot in Child Mode and removes access if the guardian is unlinked.
    public function test_child_mode_picker_and_mascot_fallback_use_the_authorized_photo_route(): void
    {
        $parent = $this->account('parent');
        $child = $this->child();
        $guardian = $this->linkGuardian($child, $parent);
        $photoUrl = route('children.photo', $child);
        $this->actingAs($parent)->getJson(route('child-mode.accounts'))->assertOk()
            ->assertJsonPath('accounts.0.photo_url', $photoUrl)
            ->assertJsonPath('accounts.0.photo_alt', 'Avatar for Mia Rivera');

        $this->post(route('child-mode.enter', $child))->assertRedirect(route('student.home'));
        $response = $this->get($photoUrl)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->assertSame(realpath(public_path(Mascot::path(Mascot::LINKA, 'main'))), $response->baseResponse->getFile()->getRealPath());
        $this->get(route('children.photo', $this->child(attributes: ['sex' => 'Male'])))->assertForbidden();

        $child->guardians()->updateExistingPivot($guardian->id, ['unlinked_at' => now()]);
        $this->get($photoUrl)->assertForbidden();
    }

    // Refuses a configuration that would place a consented photo on the public disk.
    public function test_photo_cannot_be_written_to_the_public_disk(): void
    {
        config(['kidlink.media.disk' => 'public']);
        Storage::fake('public');
        $worker = $this->account('teacher');
        $child = $this->child($worker);

        $this->actingAs($worker)->post(route('children.photo.store', $child), [
            'photo' => UploadedFile::fake()->image('child.jpg'), 'guardian_consent' => '1',
        ])->assertServerError();
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertNull($child->fresh()->photo_path);
    }
}
