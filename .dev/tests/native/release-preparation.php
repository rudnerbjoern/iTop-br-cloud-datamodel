<?php

/**
 * Exercise release preparation and the bridge dependency pin in memory.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use RuntimeException;
use SimpleXMLElement;

require_once __DIR__.'/../../../scripts/prepare-release.php';

$root = dirname(__DIR__, 3);
$version = ProjectVersion($root);
if (ReleaseBranchVersion("release/$version") !== $version) {
    throw new RuntimeException('Cannot read the current release branch.');
}
foreach (['', 'main', 'release/01.2.3', 'release/v1.2.3', 'release/1.2.3-rc1'] as $branch) {
    try {
        ReleaseBranchVersion($branch);
    } catch (RuntimeException) {
        continue;
    }
    throw new RuntimeException("Accepted an invalid release branch $branch.");
}
$manifest = file_get_contents($root.'/extension.xml');
$modules = [];
foreach (CLOUD_RELEASE_MODULES as $id) {
    $modules[$id] = file_get_contents("$root/$id/module.$id.php");
}
[$major, $minor, $patch] = explode('.', $version);
$next = "$major.$minor.".((int) $patch + 1);
[$updated, $registrations] = PrepareReleaseContents($manifest, $modules, $next, '2028-02-29');
$xml = simplexml_load_string($updated, SimpleXMLElement::class, LIBXML_NONET);
if (
    $xml === false || ReleaseMetadataVersion($xml, $registrations) !== $next
    || (string) $xml->release_date !== '2028-02-29'
) {
    throw new RuntimeException('Release preparation did not update the bundle metadata.');
}
$invalidDate = clone $xml;
$invalidDate->release_date = '2027-02-29';
$duplicateId = clone $xml;
$duplicateId->modules->module[0]->addChild('id', CLOUD_BASE_MODULE);
foreach ([$invalidDate, $duplicateId] as $invalidManifest) {
    try {
        ReleaseMetadataVersion($invalidManifest, $registrations);
    } catch (RuntimeException) {
        continue;
    }
    throw new RuntimeException('Accepted an ambiguous or invalid release descriptor.');
}
foreach ($modules as $id => $original) {
    $restored = str_replace("'$id/$next'", "'$id/$version'", $registrations[$id], $registrationsChanged);
    if ($registrationsChanged !== 1) {
        throw new RuntimeException("Expected exactly one updated $id registration.");
    }
    foreach (CLOUD_BUNDLED_DEPENDENCIES[$id] as $base) {
        $restored = str_replace("'$base/$next'", "'$base/$version'", $restored, $pinsChanged);
        if ($pinsChanged !== 1) {
            throw new RuntimeException('Expected exactly one updated bridge dependency pin.');
        }
    }
    if ($restored !== $original) {
        throw new RuntimeException("Unexpected release changes in $id.");
    }
}

$stale = $modules;
$base = CLOUD_BASE_MODULE;
$stale[CLOUD_TEEMIP_BRIDGE] = str_replace("'$base/$version'", "'$base/$next'", $stale[CLOUD_TEEMIP_BRIDGE]);
$invalidBundles = [
    'a missing bridge' => [$base => $modules[$base]],
    'a stale base dependency' => $stale,
];
foreach ($invalidBundles as $label => $invalid) {
    try {
        PrepareReleaseContents($manifest, $invalid, $next, '2028-02-29');
    } catch (RuntimeException) {
        continue;
    }
    throw new RuntimeException("Release preparation accepted $label.");
}
echo "Release preparation for all modules and their shared version passed.\n";
