<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class ViewThemeTokensTest extends TestCase
{
    // Rejects literal colors and stock Tailwind palette utilities in Blade views.
    public function test_views_use_kidlink_theme_tokens(): void
    {
        $root = dirname(__DIR__, 2).'/resources/views';
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
        $literal = '/(?<!&)#(?:[a-f\d]{8}|[a-f\d]{6}|[a-f\d]{4}|[a-f\d]{3})(?![a-z\d-])|(?:rgba?|hsla?|oklch|oklab|hwb)\(\s*[+-]?(?:\d|\.\d)/i';
        $stock = '/(?<![\w-])(?:accent|bg|border|caret|decoration|divide|fill|from|outline|placeholder|ring(?:-offset)?|shadow|stroke|text|to|via)(?:-[xysetrbl])?-(?:(?:slate|gray|zinc|neutral|stone|red|orange|amber|yellow|lime|green|emerald|teal|cyan|sky|blue|indigo|violet|purple|fuchsia|pink|rose)-\d+|black|white)(?![\w-])/';
        $violations = [];

        foreach ($files as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $previous = '';
            foreach (file($file->getPathname()) as $index => $line) {
                $exception = preg_match('/^\s*(?:\{\{--|\/\*|\/\/) Theme color exception: (?:game art|brand stripe|configured chart series|standalone error variables|black and white print)\b/', $previous);
                if (! $exception && (preg_match($literal, $line) || preg_match($stock, $line))) {
                    $violations[] = substr($file->getPathname(), strlen($root) + 1).':'.($index + 1).': '.trim($line);
                }
                $previous = $line;
            }
        }

        $this->assertSame([], $violations, implode(PHP_EOL, $violations));
    }
}
