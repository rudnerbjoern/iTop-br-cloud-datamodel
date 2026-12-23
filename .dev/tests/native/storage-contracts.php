<?php

/**
 * Verify NAS identity, data centre ownership, dashboard access and optional provider identifiers.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use PHPUnit\Framework\Assert;
use SimpleXMLElement;

/**
 * Verify NAS identity, data centre ownership, dashboard access and optional provider identifiers.
 *
 * @throws \PHPUnit\Framework\Exception If the test cannot verify the expected result.
 */
function VerifyStorageXml(SimpleXMLElement $storage): void
{
    $nas = Nodes($storage, "classes/class[@id='CloudNAS' and parent='NAS']")[0] ?? null;
    if ($nas === null) {
        Assert::fail('Managed file storage must extend the native NAS class.');
    }
    AssertIdentity($nas, ['cloud_id', 'provider_resource_id']);
    foreach (['details', 'search', 'default_search', 'list'] as $view) {
        if (!Nodes($nas, "presentation/$view//item[@id='cloud_id']")) {
            Assert::fail("The owning Cloud must be visible in the CloudNAS $view.");
        }
    }
    foreach (['NAS', 'NASFileSystem'] as $class) {
        $id = Nodes($storage, "classes/class[@id='$class']/fields/field[@id='provider_resource_id' and is_null_allowed='true']")[0] ?? null;
        if ($id === null || (string) $id->attributes('xsi', true)->type !== 'AttributeString') {
            Assert::fail("Native $class must retain an optional provider resource ID.");
        }
    }
    AssertDashboardBadge($storage, 'CloudNAS', 4, 20);
}
