<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ThemeContrastTest extends TestCase
{
    // Supplies the required text, control and topic contrast pairs for both themes.
    public static function pairs(): iterable
    {
        $theme = require __DIR__.'/../../config/kidlink/theme.php';
        $pairs = [
            ['ink', 'surface', 4.5],
            ['ink', 'surface-muted', 4.5],
            ['on-primary', 'primary', 4.5],
            ['primary', 'surface', 4.5],
            ['primary', 'background', 4.5],
            ['on-accent', 'accent', 4.5],
            ['ink-muted', 'surface', 4.5],
            ['ink-muted', 'surface-muted', 4.5],
            ['ink-muted', 'background', 4.5],
            ['focus', 'surface', 3.0],
            ['focus', 'surface-muted', 3.0],
            ['focus', 'accent', 3.0],
            ['focus', 'background', 3.0],
            ['ink', 'background', 4.5],
            ['ink-muted', 'table-head', 4.5],
            ['success', 'surface', 4.5],
            ['warning', 'surface', 4.5],
            ['danger', 'surface', 4.5],
            ['info', 'surface', 4.5],
            ['info', 'info-container', 4.5],
            ['success', 'success-container', 4.5],
            ['warning', 'warning-container', 4.5],
            ['danger', 'danger-container', 4.5],
            ['warning', 'table-head', 4.5],
            ['success', 'background', 4.5],
            ['danger', 'background', 4.5],
        ];

        foreach (['adult', 'child'] as $name) {
            foreach ($pairs as [$foreground, $background, $minimum]) {
                yield "$name $foreground on $background" => [$theme[$name][$foreground], $theme[$name][$background], $minimum];
            }

            foreach ($theme[$name] as $token => $background) {
                if (str_ends_with($token, '-container') && ! str_starts_with($token, 'on-')) {
                    yield "$name on-$token on $token" => [$theme[$name]['on-'.$token], $background, 4.5];
                }
            }

            foreach ($theme['topics'] as $topic => $background) {
                yield "$name ink on $topic" => [$theme[$name]['ink'], $background, 4.5];
            }
        }

        foreach (['red', 'yellow'] as $badge) {
            yield "sidebar ink on $badge" => [$theme['adult']['ink'], $theme['brand'][$badge], 4.5];
        }
    }

    #[DataProvider('pairs')]
    // Checks the WCAG 2.1 contrast ratio before rounding it for display.
    public function test_theme_colors_meet_contrast(string $foreground, string $background, float $minimum): void
    {
        $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/i', $foreground);
        $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/i', $background);
        $foregroundLuminance = $this->luminance($foreground);
        $backgroundLuminance = $this->luminance($background);
        $ratio = (max($foregroundLuminance, $backgroundLuminance) + 0.05)
            / (min($foregroundLuminance, $backgroundLuminance) + 0.05);

        $this->assertGreaterThanOrEqual($minimum, $ratio, sprintf('%s and %s have %.2f:1 contrast.', $foreground, $background, $ratio));
    }

    // Converts sRGB channels to linear values before applying the WCAG weights.
    private function luminance(string $hex): float
    {
        $linear = [];

        foreach (str_split(substr($hex, 1), 2) as $channel) {
            $value = hexdec($channel) / 255;
            $linear[] = $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }

        return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
    }
}
