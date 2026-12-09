<?php

/**
 * Run the source model, registration and schema checks without a live iTop installation.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use SimpleXMLElement;

require_once __DIR__ . '/../../scripts/release-version.php';

$root = dirname(__DIR__, 2);
$schemas = getenv('ITOP_SCHEMA_DIR') ?: $root . '/.tmp/schemas';
$name = 'br-cloud-datamodel';
$bridge = 'br-cloud-datamodel-bridge-for-teemip';
require_once __DIR__ . '/Native/ModuleAssets.php';
require_once __DIR__ . '/Native/Installation.php';
require_once __DIR__ . '/Native/ModelAssertions.php';
require_once __DIR__ . '/Native/CloudInventory.php';
require_once __DIR__ . '/Native/Storage.php';
require_once __DIR__ . '/Native/DatabaseServices.php';
require_once __DIR__ . '/Native/Interfaces.php';
require_once __DIR__ . '/Native/Vpn.php';
require_once __DIR__ . '/Native/Ipam.php';
require_once __DIR__ . '/Native/Nat.php';
require_once __DIR__ . '/Native/LoadBalancers.php';
require_once __DIR__ . '/Native/Security.php';

verifyInstallation($root, $name, $bridge, $schemas);
$base = simplexml_load_file("$root/$name/datamodel.$name.xml", SimpleXMLElement::class, LIBXML_NONET);
$model = simplexml_load_file("$root/$bridge/datamodel.$bridge.xml", SimpleXMLElement::class, LIBXML_NONET);
$storageModule = CLOUD_STORAGE_MODULE;
$storage = simplexml_load_file("$root/$storageModule/datamodel.$storageModule.xml", SimpleXMLElement::class, LIBXML_NONET);
verifyCloudInventoryXml($base);
verifyPresentationViews($base, $model, $storage);
verifyInterfaceXml($base, $model);
verifyDatabaseXml($base, $model);
verifyStorageXml($storage);
verifyIpamXml($model);
verifyNatXml($base, $model);
verifyVpnXml($base, $model);
verifyLoadBalancerXml($base, $model);
verifySecurityXml($base);

echo "Cloud module registration, network inventory, IP object links and XML schemas passed.\n";
