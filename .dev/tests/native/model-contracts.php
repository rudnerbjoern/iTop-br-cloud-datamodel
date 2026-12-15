<?php

/**
 * Run the source model checks without a live iTop installation.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use SimpleXMLElement;

require_once __DIR__.'/../../../scripts/release-version.php';

$root = dirname(__DIR__, 3);
$name = 'br-cloud-datamodel';
$bridge = 'br-cloud-datamodel-bridge-for-teemip';
require_once __DIR__.'/model-assertions.php';
require_once __DIR__.'/cloud-inventory.php';
require_once __DIR__.'/storage-contracts.php';
require_once __DIR__.'/database-services.php';
require_once __DIR__.'/interfaces-contracts.php';
require_once __DIR__.'/vpn-contracts.php';
require_once __DIR__.'/ipam-contracts.php';
require_once __DIR__.'/nat-contracts.php';
require_once __DIR__.'/load-balancers.php';
require_once __DIR__.'/security-contracts.php';

$base = simplexml_load_file("$root/$name/datamodel.$name.xml", SimpleXMLElement::class, LIBXML_NONET);
$model = simplexml_load_file("$root/$bridge/datamodel.$bridge.xml", SimpleXMLElement::class, LIBXML_NONET);
$storageModule = CLOUD_STORAGE_MODULE;
$storage = simplexml_load_file("$root/$storageModule/datamodel.$storageModule.xml", SimpleXMLElement::class, LIBXML_NONET);
VerifyCloudInventoryXml($base);
VerifyPresentationViews($base, $model, $storage);
VerifyInterfaceXml($base, $model);
VerifyDatabaseXml($base, $model);
VerifyStorageXml($storage);
VerifyIpamXml($model);
VerifyNatXml($base, $model);
VerifyVpnXml($base, $model);
VerifyLoadBalancerXml($base, $model);
VerifySecurityXml($base);

echo "Cloud inventory and relationship contracts passed.\n";

require __DIR__.'/release-preparation.php';

$temporary = getenv('ITOP_EXTENSION_TEST_TMP') ?: $root.'/.tmp/tests';
require __DIR__.'/../support/xml-schema-validator.php';
require __DIR__.'/../support/xml-schema-cases.php';
$validator = new \BR\Cloud\Datamodel\Tests\Support\XmlSchemaValidator();
$schemaCases = \BR\Cloud\Datamodel\Tests\Support\RunSchemaRegressions(
    $validator->ValidateFile(...),
    $validator->ValidateTree(...),
    $temporary,
);
echo $schemaCases." offline schema validation regressions passed.\n";
