<?php

namespace Tests\Unit;

use App\Exceptions\MissingDatabaseDriverException;
use App\Support\Database\PhpBinaries;
use Tests\TestCase;

class PhpBinariesTest extends TestCase
{
    // Finds an executable with the SQLite extension required by PHPUnit.
    public function test_it_finds_a_binary_that_can_load_the_driver(): void
    {
        $found = PhpBinaries::findSupporting('sqlite');

        $this->assertIsArray($found, 'Expected to find a PHP binary with pdo_sqlite.');
        $this->assertFileExists($found['path']);
        $this->assertMatchesRegularExpression('/^\d+\.\d+/', $found['version']);
    }

    public function test_it_returns_null_when_no_binary_has_the_driver()
    {
        $this->assertNull(
            PhpBinaries::findSupporting('definitely_not_a_pdo_driver'),
            'Must not fall back to the running binary, since that one is already broken.'
        );
    }

    // Uses the SQLite connection to verify the diagnostic suggests a usable binary.
    public function test_the_exception_exposes_a_usable_suggestion(): void
    {
        $exception = MissingDatabaseDriverException::forConnection(
            app(\App\Support\Database\PdoDrivers::class),
            'sqlite',
        );

        $suggested = $exception->suggestedBinary();

        $this->assertSame('sqlite', $exception->pdoDriver);
        $this->assertSame('pdo_sqlite', $exception->extensionName());
        $this->assertIsArray($suggested);
        $this->assertFileExists($suggested['path']);
        $this->assertMatchesRegularExpression('/^\d+\.\d+/', $suggested['version']);
    }
}
