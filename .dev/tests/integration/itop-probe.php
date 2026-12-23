<?php

/**
 * Run the installed model scenarios against the disposable iTop database.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use Config;
use MetaModel;
use RuntimeException;
use BR\Cloud\Datamodel\Tests\Support\TestDatabaseGuard;

require_once __DIR__.'/../support/test-database-guard.php';

TestDatabaseGuard::AssertIsolated(
    (string) getenv('ITOP_TEST_MODE'),
    (string) getenv('ITOP_TEST_DB_HOST'),
    (string) getenv('ITOP_TEST_DB_NAME'),
    (string) getenv('ITOP_TEST_DB_USER')
);
$root = rtrim(getenv('ITOP_TEST_ROOT') ?: '/var/www/html', '/\\').'/';
require $root.'approot.inc.php';
require_once $root.'core/config.class.inc.php';
$config = new Config($root.'conf/production/config-itop.php');
TestDatabaseGuard::AssertIsolated(
    (string) getenv('ITOP_TEST_MODE'),
    $config->Get('db_host'),
    $config->Get('db_name'),
    $config->Get('db_user')
);
require_once $root.'application/startup.inc.php';

$installed = GetModulesInfo();
foreach (['br-cloud-datamodel', 'itop-virtualization-mgmt', 'itop-container-mgmt'] as $module) {
    if (!isset($installed[$module])) {
        throw new RuntimeException("Required module missing from compiled model: $module");
    }
}

$hasIpv6 = isset($installed['teemip-ipv6-mgmt']);
$hasBridge = isset($installed['br-cloud-datamodel-bridge-for-teemip']);
if ($hasBridge !== isset($installed['teemip-ip-mgmt'])) {
    throw new RuntimeException('The Cloud bridge must be installed exactly when TeemIP IP management is installed.');
}
$hasStorage = isset($installed['br-cloud-datamodel-storage']);
$hasStorageBridge = isset($installed['br-cloud-datamodel-storage-bridge-for-teemip']);
require_once $root.'core/simplegraph.class.inc.php';
require_once $root.'core/relationgraph.class.inc.php';

require_once __DIR__.'/compiled-model.php';
require_once __DIR__.'/fixture-addresses.php';
require_once __DIR__.'/impact-assertions.php';
require_once __DIR__.'/cloud-inventory.php';
require_once __DIR__.'/lan-scenarios.php';
require_once __DIR__.'/nat-scenarios.php';
require_once __DIR__.'/vpn-scenarios.php';
require_once __DIR__.'/network-impacts.php';
require_once __DIR__.'/network-load-balancer.php';
require_once __DIR__.'/load-balancers.php';
require_once __DIR__.'/application-routing.php';
require_once __DIR__.'/database-services.php';
require_once __DIR__.'/file-storage.php';
require_once __DIR__.'/security-groups.php';
require_once __DIR__.'/audits.php';

VerifyCompiledModel($installed, $hasBridge, $hasIpv6, $hasStorage, $hasStorageBridge);
[$cloud, $subnets, $hostIds] = VerifyCloudInventory($hasBridge, $hasIpv6);
$addresses = new FixtureAddresses($hasBridge, $hasIpv6, $hostIds);

// Matching LAN numbers in two Clouds expose accidental cross-VDC matches.
$sharedNetworkId = '1';
[$secondCloud, $sameNumberLanIds, $lanInterfaces, $vm] = VerifyLanInterfaces($cloud, $sharedNetworkId);
if ($hasBridge) {
    if ($subnets === []) {
        throw new RuntimeException('The TeemIP profile must provide at least one subnet fixture.');
    }
    VerifyLanSubnets($sameNumberLanIds, $subnets);
}
$lan = MetaModel::GetObject('CloudLan', $sameNumberLanIds[1]);
$memberNic = $lanInterfaces[$sameNumberLanIds[1]];
$gateway = VerifyNatGateways($cloud, $secondCloud, $lan, $sharedNetworkId, $addresses);
$vpnGateways = VerifyVpnGateways($cloud, $secondCloud);
$alb = VerifyBalancerMemberships(
    $secondCloud,
    $lan,
    $gateway,
    $vpnGateways,
    $memberNic,
    $sameNumberLanIds[0],
    $addresses
);
VerifyApplicationRouting(
    $alb,
    $sameNumberLanIds[0],
    $addresses->sField,
    $addresses->Value('192.0.2.10'),
    $addresses->Ipv6Target()
);

VerifyDatabaseServices($cloud, $vm, $sameNumberLanIds, $addresses);
if ($hasStorage) {
    VerifyFileStorage($cloud, $secondCloud, $sameNumberLanIds, $hasStorageBridge, $addresses);
}
VerifySecurityGroups($secondCloud, $memberNic);
VerifyAudits($secondCloud, $memberNic, $hasStorage);

echo "Installed cloud model scenarios passed.\n";
