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

/**
 * Guard integration fixtures against running outside the disposable iTop database.
 *
 * @param string $host Database hostname from the runner or the installed iTop configuration.
 * @param string $name Database name to check against the reserved test database.
 * @param string $user Database account to check against the reserved test user.
 * @return void
 * @throws RuntimeException If test mode is disabled or any connection value differs from the test configuration.
 */
function requireTestDatabase(string $host, string $name, string $user): void
{
    if (getenv('ITOP_TEST_MODE') !== '1' || $host !== 'test-db' || $name !== 'itop_test' || $user !== 'itop_test') {
        throw new RuntimeException('This check requires the isolated iTop database.');
    }
}

requireTestDatabase((string) getenv('ITOP_TEST_DB_HOST'), (string) getenv('ITOP_TEST_DB_NAME'), (string) getenv('ITOP_TEST_DB_USER'));
$root = '/var/www/html/';
require $root . 'approot.inc.php';
require_once $root . 'core/config.class.inc.php';
$config = new Config($root . 'conf/production/config-itop.php');
requireTestDatabase($config->Get('db_host'), $config->Get('db_name'), $config->Get('db_user'));
require_once $root . 'application/startup.inc.php';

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
require_once $root . 'core/simplegraph.class.inc.php';
require_once $root . 'core/relationgraph.class.inc.php';

require_once __DIR__ . '/Integration/CompiledModel.php';
require_once __DIR__ . '/Integration/FixtureAddresses.php';
require_once __DIR__ . '/Integration/ImpactAssertions.php';
require_once __DIR__ . '/Integration/CloudInventory.php';
require_once __DIR__ . '/Integration/Lan.php';
require_once __DIR__ . '/Integration/Nat.php';
require_once __DIR__ . '/Integration/Vpn.php';
require_once __DIR__ . '/Integration/NetworkImpacts.php';
require_once __DIR__ . '/Integration/NetworkLoadBalancer.php';
require_once __DIR__ . '/Integration/LoadBalancers.php';
require_once __DIR__ . '/Integration/ApplicationRouting.php';
require_once __DIR__ . '/Integration/DatabaseServices.php';
require_once __DIR__ . '/Integration/FileStorage.php';
require_once __DIR__ . '/Integration/SecurityGroups.php';

verifyCompiledModel($installed, $hasBridge, $hasIpv6, $hasStorage, $hasStorageBridge);
[$cloud, $subnets, $hostIds] = verifyCloudInventory($hasBridge, $hasIpv6);
$addresses = new FixtureAddresses($hasBridge, $hasIpv6, $hostIds);

// Matching LAN numbers in two Clouds expose accidental cross-VDC matches.
$sharedNetworkId = '1';
[$secondCloud, $sameNumberLanIds, $lanInterfaces, $vm] = verifyLanInterfaces($cloud, $sharedNetworkId);
if ($hasBridge) {
    verifyLanSubnets($sameNumberLanIds, $subnets);
}
$lan = MetaModel::GetObject('CloudLan', $sameNumberLanIds[1]);
$memberNic = $lanInterfaces[$sameNumberLanIds[1]];
$gateway = verifyNatGateways($cloud, $secondCloud, $lan, $sharedNetworkId, $addresses);
$vpnGateways = verifyVpnGateways($cloud, $secondCloud);
$alb = verifyBalancerMemberships($secondCloud, $lan, $gateway, $vpnGateways, $memberNic, $sameNumberLanIds[0], $addresses);
verifyApplicationRouting($alb, $sameNumberLanIds[0], $addresses->field, $addresses->value('192.0.2.10'), $addresses->ipv6Target());

verifyDatabaseServices($cloud, $vm, $sameNumberLanIds, $addresses);
if ($hasStorage) {
    verifyFileStorage($cloud, $secondCloud, $sameNumberLanIds, $hasStorageBridge, $addresses);
}
verifySecurityGroups($secondCloud, $memberNic);
