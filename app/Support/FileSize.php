<?php

namespace App\Support;

class FileSize
{
    // Formats a kilobyte limit as megabytes with at most one decimal place.
    public static function megabytesFromKilobytes(int $kilobytes): string
    {
        $megabytes = number_format($kilobytes / 1024, 1, '.', '');

        return rtrim(rtrim($megabytes, '0'), '.').' MB';
    }
}
