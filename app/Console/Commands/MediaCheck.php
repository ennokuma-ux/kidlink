<?php

namespace App\Console\Commands;

use App\Modules\Profiling\ChildPhotoStorage;
use Closure;
use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Throwable;

class MediaCheck extends Command
{
    protected $signature = 'kidlink:media-check';

    private const PROBE_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    // Supplies the translated description for Artisan help.
    public function __construct()
    {
        $this->description = __('media_check.description');

        parent::__construct();
    }

    // Checks the private media disk with storage errors raised, then prints the configured target.
    public function handle(ChildPhotoStorage $media): int
    {
        $name = $this->diskName();
        config(["filesystems.disks.{$name}.throw" => true]);
        $settings = config("filesystems.disks.{$name}", []);
        $host = parse_url((string) ($settings['endpoint'] ?? ''), PHP_URL_HOST);

        try {
            $disk = $media->disk();

            return $this->probe($disk) ? self::SUCCESS : self::FAILURE;
        } catch (Throwable $exception) {
            $this->failed('resolve', $this->exceptionReason($exception));

            return self::FAILURE;
        } finally {
            $this->line(OutputFormatter::escape(__('media_check.target', [
                'disk' => $name,
                'bucket' => ($settings['bucket'] ?? '') ?: __('media_check.unset'),
                'host' => $host ?: __('media_check.unset'),
            ])));
        }
    }

    // Tests a private object and attempts cleanup even if an earlier step fails.
    private function probe(Filesystem $disk): bool
    {
        $path = 'kidlink-media-check/'.Str::uuid().'.png';
        $contents = base64_decode(self::PROBE_PNG);

        try {
            $written = $this->check('write',
                // Writes the probe with explicit private visibility.
                fn (): bool => $disk->put($path, $contents, Filesystem::VISIBILITY_PRIVATE),
            );
            $exists = $this->check('exists',
                // Checks that a successful write is visible to the disk.
                fn (): bool => $written && $disk->exists($path),
                $written ? null : 'write_incomplete',
            );
            $matches = $this->check('read',
                // Compares the disk stream with the bytes sent to storage.
                fn (): bool => $exists && $this->matches($disk, $path, $contents),
                $exists ? null : 'exists_incomplete',
            );
        } finally {
            $deleted = $this->check('delete',
                // Removes the probe by its unique path.
                fn (): bool => $disk->delete($path),
            );
            $gone = $this->check('gone',
                // Verifies removal with a separate storage lookup.
                fn (): bool => ! $disk->exists($path),
            );
        }

        return $written && $exists && $matches && $deleted && $gone;
    }

    // Reports one step and turns a storage exception into a failed result.
    private function check(string $step, Closure $action, ?string $failure = null): bool
    {
        try {
            $passed = $action();
        } catch (Throwable $exception) {
            $this->failed($step, $this->exceptionReason($exception));

            return false;
        }

        if ($passed) {
            $this->info(__('media_check.ok', ['step' => __("media_check.steps.{$step}")]));
        } else {
            $this->failed($step, __('media_check.failures.'.($failure ?? $step)));
        }

        return $passed;
    }

    // Compares the streamed bytes and closes the stream after reading.
    private function matches(Filesystem $disk, string $path, string $expected): bool
    {
        $stream = $disk->readStream($path);

        if (! is_resource($stream)) {
            return false;
        }

        try {
            return stream_get_contents($stream) === $expected;
        } finally {
            fclose($stream);
        }
    }

    // Prints failure details without interpreting console markup from the message.
    private function failed(string $step, string $reason): void
    {
        $this->error(OutputFormatter::escape(__('media_check.failed', [
            'step' => __("media_check.steps.{$step}"),
            'reason' => $reason,
        ])));
    }

    // Redacts configured credentials and URLs before shortening an exception message.
    private function exceptionReason(Throwable $exception): string
    {
        $settings = config('filesystems.disks.'.$this->diskName(), []);
        $endpoint = (string) ($settings['endpoint'] ?? '');
        $credentials = [
            $settings['key'] ?? null,
            $settings['secret'] ?? null,
            $settings['token'] ?? null,
            parse_url($endpoint, PHP_URL_USER),
            parse_url($endpoint, PHP_URL_PASS),
        ];
        $message = preg_replace('~https?://[^\s<>"\']+~i', '[redacted URL]', $exception->getMessage());

        foreach ($credentials as $credential) {
            if (is_string($credential) && $credential !== '') {
                $message = str_replace([$credential, rawurlencode($credential), urlencode($credential)], '[redacted]', $message);
            }
        }

        $message = preg_replace('/[\x00-\x1f\x7f]+/', ' ', $message);
        $code = $this->storageErrorCode($exception);

        return $exception::class.($code ? " [{$code}]" : '').': '.mb_substr($message, 0, 300);
    }

    // Finds the S3 error code, such as AccessDenied, anywhere in the exception chain.
    private function storageErrorCode(Throwable $exception): ?string
    {
        for ($current = $exception; $current; $current = $current->getPrevious()) {
            if (method_exists($current, 'getAwsErrorCode') && $current->getAwsErrorCode()) {
                return preg_replace('/[^A-Za-z0-9.]/', '', (string) $current->getAwsErrorCode());
            }
        }

        return null;
    }

    // Uses the same configured name and fallback as the private media resolver.
    private function diskName(): string
    {
        return trim((string) config('kidlink.media.disk')) ?: 'local';
    }
}
