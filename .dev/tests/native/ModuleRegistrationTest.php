<?php

/**
 * Run the source model, registration and schema checks without a live iTop installation.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

require_once __DIR__.'/../../../scripts/release-version.php';

require_once __DIR__.'/model-assertions.php';
require_once __DIR__.'/module-assets.php';
require_once __DIR__.'/installation.php';
require_once __DIR__.'/audits.php';
require_once __DIR__.'/../support/xml-schema-validator.php';

/**
 * Isolate native registration doubles from the installed application.
 *
 * @since 0.4.0
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class ModuleRegistrationTest extends TestCase
{
    protected function setUp(): void
    {
        require_once __DIR__.'/../support/module-capture.php';
        require_once __DIR__.'/../support/bundle-files.php';
    }

    /**
     * @throws \PHPUnit\Framework\ExpectationFailedException If the observed result differs from the fixture.
     * @throws \RuntimeException If a required project input is missing or invalid.
     */
    #[Test]
    public function BundleFilesAndSchemas(): void
    {
        $root = dirname(__DIR__, 3);
        foreach (['README.md', 'extension.xml', '.dev/requirements/README.md', 'phpunit.xml.dist'] as $path) {
            self::assertFileExists($root.'/'.$path);
        }
        self::assertSame(CLOUD_RELEASE_MODULES, array_keys(BundleFiles::Modules($root)));
        $schemas = getenv('ITOP_SCHEMA_DIR') ?: $root.'/.tmp/schemas';
        $validator = new Support\XmlSchemaValidator();
        $files = ['extension.xml' => 'extension.xsd'];
        foreach (CLOUD_RELEASE_MODULES as $module) {
            $files["$module/datamodel.$module.xml"] = '3.3/itop_design.xsd';
        }
        foreach ($files as $file => $schema) {
            self::assertTrue($validator->ValidateFile(
                "$root/$file",
                "https://rudnerbjoern.github.io/iTop-schema/$schema",
                "$schemas/$schema"
            ));
        }
    }

    /**
     * @throws \RuntimeException If a required project input is missing or invalid.
     */
    #[Test]
    public function InstallerDependenciesAndAssets(): void
    {
        VerifyInstallation(dirname(__DIR__, 3), CLOUD_BASE_MODULE, CLOUD_TEEMIP_BRIDGE);
    }

    /**
     * @throws \PHPUnit\Framework\AssertionFailedError If a required contract is violated.
     * @throws \RuntimeException If a required project input is missing or invalid.
     */
    #[Test]
    public function AuditDefinitions(): void
    {
        $root = dirname(__DIR__, 3);
        foreach (BundleFiles::Modules($root) as $id => $directory) {
            require $directory.'/module.'.$id.'.php';
        }
        VerifyAuditDefinitions($root, ProjectVersion($root));
    }
}
