<?php

/** Start the installed cloud scenarios outside the PHPUnit process. */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use BR\Cloud\Datamodel\Tests\Support\TestDatabaseGuard;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Verify the installed cloud model in a guarded iTop process.
 *
 * @since 0.4.0
 */
final class InstalledExtensionTest extends TestCase
{
    /**
     * Run the dependent model scenarios together in the disposable installation.
     * @throws \RuntimeException If the database target is outside the isolated test environment.
     * @throws \PHPUnit\Framework\Exception If PHPUnit cannot evaluate or satisfy a process assertion.
     * @throws \PHPUnit\Framework\InvalidArgumentException If the isolated iTop process produces an invalid assertion value.
     */
    #[Test]
    public function InstalledModelScenarios(): void
    {
        require_once __DIR__.'/../support/test-database-guard.php';
        TestDatabaseGuard::AssertIsolated(
            (string) getenv('ITOP_TEST_MODE'),
            (string) getenv('ITOP_TEST_DB_HOST'),
            (string) getenv('ITOP_TEST_DB_NAME'),
            (string) getenv('ITOP_TEST_DB_USER')
        );

        $process = proc_open(
            [PHP_BINARY, __DIR__.'/itop-probe.php'],
            [STDIN, ['pipe', 'w'], STDERR],
            $pipes,
            dirname(__DIR__, 3)
        );
        self::assertIsResource($process);
        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        self::assertSame(0, proc_close($process), (string) $output);
        self::assertIsString($output);
        self::assertStringEndsWith("Installed cloud model scenarios passed.\n", $output);
    }
}
