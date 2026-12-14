<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class IconCatalogTest extends TestCase
{
    // Fails when a view or the KidLink config names an icon that has no mask rule, which renders as a black square.
    public function test_every_icon_name_used_in_views_and_config_has_an_icon_rule(): void
    {
        $css = File::get(public_path('css/icons.css'));
        $missing = [];

        foreach ($this->iconNames() as $name => $files) {
            if (! preg_match('/\.ico-'.preg_quote($name, '/').'\s*[{,]/', $css)) {
                $missing[] = $name.' ('.implode(', ', array_unique($files)).')';
            }
        }

        $this->assertSame([], $missing, 'Icons without a rule in public/css/icons.css: '.implode('; ', $missing));
    }

    // Keeps every registered icon backed by an SVG file in the icon folder.
    public function test_every_icon_rule_points_to_an_existing_svg(): void
    {
        preg_match_all("/url\\('\\.\\.\\/assets\\/icons\\/([a-z0-9-]+\\.svg)'\\)/", File::get(public_path('css/icons.css')), $matches);

        $this->assertNotEmpty($matches[1]);
        foreach ($matches[1] as $file) {
            $this->assertFileExists(public_path('assets/icons/'.$file));
        }
    }

    // Collects literal icon names from icon components, icon props, ico classes and config entries.
    private function iconNames(): array
    {
        $names = [];
        $patterns = ['/<x-icon\b[^>]*\bname="([a-z0-9-]+)"/', '/\sicon="([a-z0-9-]+)"/', '/\bico-([a-z0-9-]+)\b(?![-{])/'];

        foreach (File::allFiles(resource_path('views')) as $file) {
            $source = $file->getContents();
            foreach ($patterns as $pattern) {
                preg_match_all($pattern, $source, $matches);
                foreach ($matches[1] as $name) {
                    $names[$name][] = $file->getRelativePathname();
                }
            }
        }

        foreach (File::files(config_path('kidlink')) as $file) {
            preg_match_all("/'icon'\\s*=>\\s*'([a-z0-9-]+)'/", $file->getContents(), $matches);
            foreach ($matches[1] as $name) {
                $names[$name][] = 'config/kidlink/'.$file->getFilename();
            }
        }

        return $names;
    }
}
