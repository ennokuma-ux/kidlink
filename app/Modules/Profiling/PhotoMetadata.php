<?php

namespace App\Modules\Profiling;

use Illuminate\Validation\ValidationException;

final class PhotoMetadata
{
    // Returns the original image data with metadata and trailing bytes removed.
    public function strip(string $bytes, int $type): string
    {
        return $type === IMAGETYPE_PNG ? $this->png($bytes) : $this->jpeg($bytes);
    }

    // Preserves pixel data and standard rendering chunks, including transparency.
    private function png(string $bytes): string
    {
        $image = "\x89PNG\r\n\x1a\n";
        $end = strlen($bytes);
        $hasData = false;
        if (! str_starts_with($bytes, $image)) {
            $this->invalid();
        }

        for ($offset = 8; $offset <= $end - 12; $offset += $length + 12) {
            $length = unpack('N', $bytes, $offset)[1];
            $type = substr($bytes, $offset + 4, 4);
            if ($length > $end - $offset - 12 || ($offset === 8 && ($type !== 'IHDR' || $length !== 13))) {
                $this->invalid();
            }

            $chunk = substr($bytes, $offset + 4, $length + 4);
            if (hash('crc32b', $chunk, true) !== substr($bytes, $offset + 8 + $length, 4)) {
                $this->invalid();
            }
            if (in_array($type, ['IHDR', 'PLTE', 'tRNS', 'IDAT', 'IEND', 'gAMA', 'cHRM', 'sRGB', 'sBIT'], true)) {
                $image .= substr($bytes, $offset, $length + 12);
            }
            $hasData = $hasData || $type === 'IDAT';
            if ($type === 'IEND' && $length === 0 && $hasData) {
                return $image;
            }
        }

        $this->invalid();
    }

    // Removes JPEG application metadata while preserving scan data and decoding markers.
    private function jpeg(string $bytes): string
    {
        $image = "\xff\xd8";
        $end = strlen($bytes);
        $hasScan = false;
        if (! str_starts_with($bytes, $image)) {
            $this->invalid();
        }

        for ($offset = 2; $offset < $end - 1;) {
            if ($bytes[$offset++] !== "\xff") {
                $this->invalid();
            }
            $offset += strspn($bytes, "\xff", $offset);
            if ($offset >= $end) {
                $this->invalid();
            }
            $marker = ord($bytes[$offset++]);
            if ($marker === 0xd9 && $hasScan) {
                return $image."\xff\xd9";
            }
            if ($marker === 0xd8 || $marker === 0 || $offset > $end - 2) {
                $this->invalid();
            }

            $length = unpack('n', $bytes, $offset)[1];
            if ($length < 2 || $length > $end - $offset) {
                $this->invalid();
            }
            $isApplication = $marker >= 0xe0 && $marker <= 0xef;
            if ((! $isApplication || $marker === 0xee) && $marker !== 0xfe) {
                $image .= "\xff".chr($marker).substr($bytes, $offset, $length);
            }
            $offset += $length;
            if ($marker === 0xda) {
                $hasScan = true;
                $next = $this->scanEnd($bytes, $offset);
                $image .= substr($bytes, $offset, $next - $offset);
                $offset = $next;
            }
        }

        $this->invalid();
    }

    // Locates the next marker after stuffed bytes and restart markers in a JPEG scan.
    private function scanEnd(string $bytes, int $offset): int
    {
        while (($marker = strpos($bytes, "\xff", $offset)) !== false) {
            $offset = $marker + strspn($bytes, "\xff", $marker);
            $code = isset($bytes[$offset]) ? ord($bytes[$offset++]) : 0xff;
            if ($code !== 0 && ($code < 0xd0 || $code > 0xd7)) {
                return $marker;
            }
        }

        $this->invalid();
    }

    // Reports malformed photo data using the existing upload validation message.
    private function invalid(): never
    {
        throw ValidationException::withMessages(['photo' => __('profiling.errors.photo_invalid')]);
    }
}
