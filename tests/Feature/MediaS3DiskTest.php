<?php

namespace Tests\Feature;

use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Profiling\ChildPhotoStorage;
use Aws\Command;
use Aws\MockHandler;
use Aws\Result;
use Aws\S3\Exception\S3Exception;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\AwsS3V3\AwsS3V3Adapter;
use League\Flysystem\UnableToWriteFile;
use LogicException;
use Mockery;
use RuntimeException;
use Tests\Feature\Concerns\CreatesAttendanceFixtures;
use Tests\TestCase;

class MediaS3DiskTest extends TestCase
{
    use CreatesAttendanceFixtures;
    use RefreshDatabase;

    private const ACCESS_KEY = 'test-media-access-key';

    private const SECRET = 'test-media+secret';

    private const ENDPOINT = 'https://example.supabase.co/storage/v1/s3';

    // Configures S3 tests with placeholder credentials and no live endpoint.
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'kidlink.media.disk' => 's3',
            'filesystems.disks.s3.key' => self::ACCESS_KEY,
            'filesystems.disks.s3.secret' => self::SECRET,
            'filesystems.disks.s3.region' => 'ap-southeast-1',
            'filesystems.disks.s3.bucket' => 'kidlink-media',
            'filesystems.disks.s3.endpoint' => self::ENDPOINT,
        ]);
    }

    // Builds the real adapter using Render's string flag and inspects it without performing storage I/O.
    public function test_the_s3_disk_builds_a_path_style_client_for_supabase(): void
    {
        $variable = 'AWS_USE_PATH_STYLE_ENDPOINT';
        $original = $_SERVER[$variable] ?? null;

        try {
            $_SERVER[$variable] = 'true';
            $filesystems = require config_path('filesystems.php');
            config(['filesystems.disks.s3.use_path_style_endpoint' => $filesystems['disks']['s3']['use_path_style_endpoint']]);
        } finally {
            if ($original === null) {
                unset($_SERVER[$variable]);
            } else {
                $_SERVER[$variable] = $original;
            }
        }

        $disk = Storage::disk('s3');
        $this->assertInstanceOf(AwsS3V3Adapter::class, $disk->getAdapter());

        $client = $disk->getClient();
        $this->assertTrue($client->getConfig('use_path_style_endpoint'));
        $this->assertSame(self::ENDPOINT, (string) $client->getEndpoint());
        $this->assertSame('ap-southeast-1', $client->getRegion());
        $this->assertSame('when_required', $client->getConfig('request_checksum_calculation'));
        $this->assertSame('when_required', $client->getConfig('response_checksum_validation'));
    }

    // Captures the SDK request locally to verify how private file visibility is serialized.
    public function test_a_private_file_upload_sends_the_private_acl_header(): void
    {
        $handler = new MockHandler([new Result]);
        config(['filesystems.disks.s3.handler' => $handler]);
        $disk = Storage::disk('s3');
        $upload = UploadedFile::fake()->createWithContent('probe.txt', 'Media fixture');

        $this->assertSame('media/probe.txt', $disk->putFileAs('media', $upload, 'probe.txt', 'private'));
        $this->assertSame('PutObject', $handler->getLastCommand()->getName());
        $this->assertSame('private', $handler->getLastRequest()->getHeaderLine('x-amz-acl'));
    }

    // Accepts the private S3 configuration and rejects it once visibility becomes public.
    public function test_child_photo_storage_requires_a_private_s3_disk(): void
    {
        $media = app(ChildPhotoStorage::class);
        $this->assertSame(Storage::disk('s3'), $media->disk());

        config(['filesystems.disks.s3.visibility' => 'public']);

        $this->expectException(LogicException::class);
        $media->disk();
    }

    // Uploads, streams, replaces and removes a child photo through the S3-backed routes.
    public function test_child_photos_use_the_configured_s3_disk(): void
    {
        $disk = Storage::fake('s3');
        $worker = $this->account('teacher');
        $child = $this->child($worker);
        $uploadUrl = route('children.photo.store', $child);
        $photoUrl = route('children.photo', $child);

        $this->actingAs($worker)->post($uploadUrl, [
            'photo' => UploadedFile::fake()->image('original.png'),
            'guardian_consent' => '1',
        ])->assertRedirect(route('children.edit', $child))->assertSessionHasNoErrors();

        $original = $child->fresh()->photo_path;
        $disk->assertExists($original);
        $response = $this->get($photoUrl)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->assertSame($disk->get($original), $response->streamedContent());
        $this->actingAs($this->account('teacher'))->get($photoUrl)->assertForbidden();

        $this->actingAs($worker)->post($uploadUrl, [
            'photo' => UploadedFile::fake()->image('replacement.jpg'),
            'guardian_consent' => '1',
        ])->assertRedirect(route('children.edit', $child))->assertSessionHasNoErrors();

        $replacement = $child->fresh()->photo_path;
        $disk->assertMissing($original);
        $disk->assertExists($replacement);

        $this->delete(route('children.photo.destroy', $child))->assertRedirect(route('children.edit', $child));
        $disk->assertMissing($replacement);
        $this->assertNull($child->fresh()->photo_path);
    }

    // Stores an excused attendance proof on S3 and streams the original bytes to assigned staff.
    public function test_excused_attendance_proofs_use_the_configured_s3_disk(): void
    {
        $disk = Storage::fake('s3');
        $this->startAttendanceDay();
        $child = $this->enrolledChild();
        $upload = UploadedFile::fake()->image('proof.png');
        $contents = file_get_contents($upload->getPathname());
        $record = $this->publish([$child->id => [
            'status' => AttendanceStatus::Excused->value,
            'reason' => 'Medical visit',
            'proof' => $upload,
        ]])->records()->sole();

        $disk->assertExists($record->proof_path);
        $proofUrl = route('attendance.proof.record', $record);
        $response = $this->get($proofUrl)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertSame($contents, $response->streamedContent());
        $this->actingAs($this->account('teacher'))->get($proofUrl)->assertForbidden();
    }

    // Reports each successful probe step and leaves the fake bucket empty.
    public function test_media_check_completes_all_steps_and_removes_its_object(): void
    {
        $disk = Storage::fake('s3');

        $this->assertSame(0, Artisan::call('kidlink:media-check'));
        $output = Artisan::output();

        $this->assertSame([
            'OK Write private object',
            'OK Confirm object exists',
            'OK Read and compare object',
            'OK Delete object',
            'OK Confirm object is gone',
            'Disk s3, bucket kidlink-media, endpoint host example.supabase.co',
        ], preg_split('/\R/', trim($output)));
        $this->assertStringNotContainsString(self::SECRET, $output);
        $this->assertSame([], $disk->allFiles());
    }

    // Treats a silent write failure as a failed check and still attempts removal.
    public function test_media_check_fails_when_the_disk_refuses_the_write(): void
    {
        $disk = Mockery::mock(Filesystem::class);
        $disk->shouldReceive('put')->once()
            ->with(Mockery::pattern('~^kidlink-media-check/[a-f0-9-]{36}\.png$~'), Mockery::type('string'), 'private')
            ->andReturnFalse();
        $disk->shouldReceive('delete')->once()->andReturnTrue();
        $disk->shouldReceive('exists')->once()->andReturnFalse();
        Storage::set('s3', $disk);

        $this->assertSame(1, Artisan::call('kidlink:media-check'));
        $output = Artisan::output();

        $this->assertStringContainsString('FAILED Write private object. Storage refused the write.', $output);
        $this->assertStringContainsString('OK Confirm object is gone', $output);
        $this->assertStringNotContainsString(self::SECRET, $output);
    }

    // Cleans up after a read exception and redacts and truncates diagnostic details.
    public function test_media_check_cleans_up_and_redacts_credentials_after_a_read_exception(): void
    {
        $fake = Storage::fake('s3');
        $disk = Mockery::mock($fake);
        $endpoint = 'https://endpoint-user:endpoint-password@example.supabase.co/storage/v1/s3';
        config(['filesystems.disks.s3.endpoint' => $endpoint]);
        $message = self::ACCESS_KEY.' '.self::SECRET.' '.rawurlencode(self::SECRET)."\n".$endpoint.' '.str_repeat('x', 300).'end-of-message';
        $disk->shouldReceive('readStream')->once()->andThrow(new RuntimeException($message));
        Storage::set('s3', $disk);

        $this->assertSame(1, Artisan::call('kidlink:media-check'));
        $output = Artisan::output();

        $this->assertStringContainsString('FAILED Read and compare object. RuntimeException: [redacted] [redacted] [redacted] [redacted URL]', $output);
        $this->assertMatchesRegularExpression('/RuntimeException: [^\r\n]{300}\r?\n/', $output);
        $this->assertStringContainsString('OK Confirm object is gone', $output);
        $this->assertStringContainsString('Disk s3, bucket kidlink-media, endpoint host example.supabase.co', $output);
        foreach ([self::ACCESS_KEY, self::SECRET, rawurlencode(self::SECRET), 'endpoint-user', 'endpoint-password', 'end-of-message'] as $redacted) {
            $this->assertStringNotContainsString($redacted, $output);
        }
        $this->assertSame([], $fake->allFiles());
    }

    // Shows the S3 error code from a storage exception chain so a refused write can be diagnosed.
    public function test_media_check_shows_the_s3_error_code_of_a_refused_write(): void
    {
        $refusal = new S3Exception('Access denied for '.self::SECRET, new Command('PutObject'), ['code' => 'AccessDenied']);
        $disk = Mockery::mock(Filesystem::class);
        $disk->shouldReceive('put')->once()->andThrow(UnableToWriteFile::atLocation('probe.png', $refusal->getMessage(), $refusal));
        $disk->shouldReceive('delete')->once()->andReturnTrue();
        $disk->shouldReceive('exists')->once()->andReturnFalse();
        Storage::set('s3', $disk);

        $this->assertSame(1, Artisan::call('kidlink:media-check'));
        $output = Artisan::output();

        $this->assertStringContainsString('FAILED Write private object. '.UnableToWriteFile::class.' [AccessDenied]:', $output);
        $this->assertStringNotContainsString(self::SECRET, $output);
        $this->assertTrue(config('filesystems.disks.s3.throw'));
    }
}
