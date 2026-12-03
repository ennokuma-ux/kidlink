<?php

namespace App\Support;

final class RecordColors
{
    // Resolves the shared semantic theme token for a record.
    public static function token(string $category, ?string $value): string
    {
        $colors = config('kidlink.records.colors');

        return $colors[$category][$value] ?? $colors['default'];
    }

    // Resolves the theme color for chart renderers that need a concrete color.
    public static function color(string $category, ?string $value): string
    {
        return config('kidlink.theme.adult')[self::token($category, $value)];
    }
}
