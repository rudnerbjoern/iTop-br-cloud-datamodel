<?php

/**
 * Verify NAS identity, data centre ownership, dashboard access and optional provider identifiers.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use RuntimeException;
use SimpleXMLElement;

/** Verify NAS identity, data centre ownership, dashboard access and optional provider identifiers. */
function verifyStorageXml(SimpleXMLElement $storage): void
{
    $nas = $storage->xpath("classes/class[@id='CloudNAS' and parent='NAS']")[0] ?? null;
    if ($nas === null) {
        throw new RuntimeException('Managed file storage must extend the native NAS class.');
    }
    assertIdentity($nas, ['cloud_id', 'provider_resource_id']);
    foreach (['details', 'search', 'default_search', 'list'] as $view) {
        if (!$nas->xpath("presentation/$view//item[@id='cloud_id']")) {
            throw new RuntimeException("The owning Cloud must be visible in the CloudNAS $view.");
        }
    }
    foreach (['NAS', 'NASFileSystem'] as $class) {
        $id = $storage->xpath("classes/class[@id='$class']/fields/field[@id='provider_resource_id' and is_null_allowed='true']")[0] ?? null;
        if ($id === null || (string) $id->attributes('xsi', true)->type !== 'AttributeString') {
            throw new RuntimeException("Native $class must retain an optional provider resource ID.");
        }
    }
    assertDashboardBadge($storage, 'CloudNAS', 4, 20);
}
