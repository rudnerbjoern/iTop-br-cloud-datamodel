<?php

/** Exercise the native XML merger without loading iTop into PHPUnit. */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Check every supported module order against installed iTop and TeemIP sources.
 *
 * @since 0.4.0
 */
final class PresentationTest extends TestCase
{
    /**
     * Ensure the LAN and VPN layouts survive native presentation merging.
     *
     * @throws \PHPUnit\Framework\Exception If the test cannot verify the expected result.
     */
    #[Test]
    public function NicAndVpnForms(): void
    {
        $root = dirname(__DIR__, 4).'/itop-development-3-3';
        $web = getenv('ITOP_WEB_ROOT') ?: $root.'/itop/web';
        $teemip = getenv('TEEMIP_BUNDLE_ROOT') ?: $root.'/extensions/teemip-core-ip-mgmt';
        $command = [PHP_BINARY];
        if (PHP_OS_FAMILY === 'Windows') {
            foreach (['gd', 'mysqli', 'soap'] as $extension) {
                if (!extension_loaded($extension)) {
                    array_push($command, '-d', 'extension='.$extension);
                }
            }
        }
        array_push($command, __DIR__.'/presentation-merge.php', $web, $teemip);
        $process = proc_open($command, [STDIN, ['pipe', 'w'], STDERR], $pipes);
        self::assertIsResource($process);
        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        self::assertSame(0, proc_close($process), (string) $output);
        self::assertIsString($output);
        foreach (['Bare', 'Cloud before TeemIP', 'TeemIP before Cloud'] as $profile) {
            self::assertStringContainsString("$profile: NIC form and VPN summaries passed.", $output);
        }
    }
}
