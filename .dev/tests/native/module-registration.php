<?php

/**
 * Run the source model, registration and schema checks without a live iTop installation.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

require_once __DIR__.'/../../../scripts/release-version.php';

$root = dirname(__DIR__, 3);
$schemas = getenv('ITOP_SCHEMA_DIR') ?: $root.'/.tmp/schemas';
$name = 'br-cloud-datamodel';
$bridge = 'br-cloud-datamodel-bridge-for-teemip';
require_once __DIR__.'/module-assets.php';
require_once __DIR__.'/installation.php';
require_once __DIR__.'/audits.php';
require_once __DIR__.'/../support/xml-schema-validator.php';
require_once __DIR__.'/../support/module-capture.php';
require_once __DIR__.'/../support/bundle-files.php';

foreach (['README.md', 'extension.xml', '.dev/requirements/README.md', '.dev/tests/run.php'] as $path) {
    if (!is_file($root.'/'.$path)) {
        throw new \RuntimeException('Missing bundle-owned project file: '.$path);
    }
}
VerifyInstallation($root, $name, $bridge, $schemas);
VerifyAuditDefinitions($root, ProjectVersion($root));
echo "Module registrations, dictionaries, icons and schemas passed.\n";
