<?php

namespace Tests\Feature;

use App\Support\FileSize;
use Tests\TestCase;

class RevisionR10UploadLimitsTest extends TestCase
{
    // Shows the configured photo limit and a link back when a POST exceeds PHP's limit.
    public function test_oversized_post_renders_the_friendly_error_page(): void
    {
        $postMaxSize = ini_parse_quantity(ini_get('post_max_size'));
        $form = route('children.edit', 1);
        config(['app.debug' => false, 'kidlink.media.max_upload_kb' => 1536]);

        $this->withServerVariables(['CONTENT_LENGTH' => $postMaxSize + 1])
            ->from($form)->post(route('children.photo.store', 1))
            ->assertStatus(413)->assertSeeText('The file is too big to send. Choose a smaller photo or file.')
            ->assertSeeText('Child photos can be up to 1.5 MB. Go back and try again.')
            ->assertSee('href="'.$form.'">Go back</a>', false);
    }

    // Formats whole and fractional megabytes without trailing zeroes.
    public function test_upload_limit_formatter_uses_at_most_one_decimal(): void
    {
        $this->assertSame('4 MB', FileSize::megabytesFromKilobytes(4096));
        $this->assertSame('10 MB', FileSize::megabytesFromKilobytes(10240));
        $this->assertSame('1.5 MB', FileSize::megabytesFromKilobytes(1536));
    }
}
