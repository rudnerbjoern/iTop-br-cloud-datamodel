<?php

/**
 * Verify the Cloud data model's native iTop and TeemIP contracts in the disposable installation.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

// The environment dispatcher starts this file in a separate PHP process.

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use AttributeExternalKey;
use AttributeIPAddress;
use AttributeLinkedSetIndirect;
use AttributeString;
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

$classes = [
    'CloudDatabaseService' => 'FunctionalCI', 'DBServer' => 'SoftwareInstance',
    'CloudClassicLoadBalancer' => 'CloudNetworkResource',
    'lnkCloudClassicLoadBalancerToLogicalInterface' => 'cmdbAbstractObject',
    'CloudPrivateCrossConnect' => 'FunctionalCI', 'CloudBackupUnit' => 'FunctionalCI',
    'CloudNetworkResource' => 'FunctionalCI', 'CloudBlockVolume' => 'FunctionalCI',
    'lnkCloudBlockVolumeToVirtualMachine' => 'cmdbAbstractObject',
    'Cloud' => 'VirtualHost', 'VirtualMachine' => 'VirtualDevice', 'LogicalInterface' => 'IPInterface',
    'ContainerCluster' => 'ContainerVirtualHost', 'ContainerHost' => 'ContainerVirtualHost',
    'ContainerApplication' => 'SoftwareInstance', 'ContainerImage' => 'cmdbAbstractObject',
];
$references = [
    ['CloudDatabaseService', 'cloud_lan_id', 'CloudLan', true],
    ['CloudLoadBalancerTargetGroupMember', 'target_group_id', 'CloudLoadBalancerTargetGroup', false],
    ['lnkCloudClassicLoadBalancerToLogicalInterface', 'load_balancer_id', 'CloudClassicLoadBalancer', false],
    ['lnkCloudClassicLoadBalancerToLogicalInterface', 'logicalinterface_id', 'LogicalInterface', false],
    ['CloudDatabaseService', 'provider_id', 'Organization', false],
    ['CloudDatabaseService', 'location_id', 'Location', true],
    ['DBServer', 'system_id', 'FunctionalCI', false],
    ['DatabaseSchema', 'dbserver_id', 'DBServer', false],
    ['CloudBlockVolume', 'cloud_id', 'Cloud', false],
    ['CloudBlockVolume', 'backup_unit_id', 'CloudBackupUnit', true],
    ['lnkCloudBlockVolumeToVirtualMachine', 'volume_id', 'CloudBlockVolume', false],
    ['lnkCloudBlockVolumeToVirtualMachine', 'virtualmachine_id', 'VirtualMachine', false],
    ['CloudLan', 'cloud_id', 'Cloud', false],
    ['CloudLan', 'cross_connect_id', 'CloudPrivateCrossConnect', true],
    ['CloudNatGateway', 'cloud_id', 'Cloud', false],
    ['CloudNetworkLoadBalancerListenerAddress', 'load_balancer_id', 'CloudManagedLoadBalancer', false],
    ['CloudNetworkLoadBalancerBackendAddress', 'load_balancer_id', 'CloudManagedLoadBalancer', false],
    ['CloudNetworkLoadBalancerForwardingRule', 'load_balancer_id', 'CloudNetworkLoadBalancer', false],
    ['VirtualMachine', 'virtualhost_id', 'VirtualHost', false],
    ['LogicalInterface', 'virtualmachine_id', 'VirtualMachine', false],
    ['LogicalInterface', 'cloud_lan_id', 'CloudLan', true],
    ['ContainerHost', 'system_id', 'FunctionalCI', false],
    ['ContainerHost', 'containercluster_id', 'ContainerCluster', true],
    ['ContainerApplication', 'containervirtualhost_id', 'ContainerVirtualHost', false],
    ['lnkContainerApplicationToImage', 'containerapplication_id', 'ContainerApplication', false],
    ['lnkContainerApplicationToImage', 'containerimage_id', 'ContainerImage', false],
];
$hasStorage = isset($installed['br-cloud-datamodel-storage']);
$hasStorageBridge = isset($installed['br-cloud-datamodel-storage-bridge-for-teemip']);
if ($hasStorage !== isset($installed['itop-storage-mgmt']) || $hasStorageBridge !== ($hasStorage && $hasBridge)
    || MetaModel::IsValidClass('CloudNAS') !== $hasStorage) {
    throw new RuntimeException('Managed file storage modules must follow the installed Storage Management and IPAM choices.');
}
if ($hasStorage) {
    $classes['CloudNAS'] = 'NAS';
    $references[] = ['CloudNAS', 'cloud_id', 'Cloud', false];
    $references[] = ['CloudNAS', 'cloud_lan_id', 'CloudLan', false];
    $references[] = ['NASFileSystem', 'nas_id', 'NAS', false];
    if ($hasStorageBridge) {
        $references[] = ['CloudNAS', 'ipaddress_id', 'IPAddress', true];
    }
}
if (isset($installed['teemip-ip-mgmt'])) {
    $classes += ['IPv4Address' => 'IPAddress', 'IPv4Subnet' => 'IPSubnet'];
    $references[] = ['IPv4Address', 'subnet_id', 'IPv4Subnet', true];
}
if ($hasIpv6) {
    $classes += ['IPv6Address' => 'IPAddress', 'IPv6Subnet' => 'IPSubnet'];
    $references[] = ['IPv6Address', 'subnet_id', 'IPv6Subnet', true];
}
if ($hasBridge) {
    $references[] = ['CloudClassicLoadBalancer', 'ip_address_id', 'IPAddress', true];
    $references[] = ['CloudDatabaseService', 'ipaddress_id', 'IPAddress', true];
    $references[] = ['CloudLoadBalancerTargetGroupMember', 'ipaddress_id', 'IPAddress', false];
    $references[] = ['CloudNatGatewayLanAddress', 'ipaddress_id', 'IPAddress', false];
    $references[] = ['CloudNatGatewayPublicAddress', 'ipaddress_id', 'IPAddress', false];
    $references[] = ['lnkCloudToIPObject', 'cloud_id', 'Cloud', false];
    $references[] = ['lnkCloudToIPObject', 'ipobject_id', 'IPObject', false];
    $references[] = ['lnkCloudLanToIPSubnet', 'cloudlan_id', 'CloudLan', false];
    $references[] = ['lnkCloudLanToIPSubnet', 'ipsubnet_id', 'IPSubnet', false];
}
if (isset($installed['teemip-virtualization-mgmt-adaptor'])) {
    $references[] = ['VirtualMachine', 'managementip_id', 'IPAddress', true];
}
foreach ($classes as $class => $parent) {
    if (!MetaModel::IsValidClass($class) || !is_subclass_of($class, $parent)) {
        throw new RuntimeException("Expected $class to inherit from $parent.");
    }
}
foreach ($references as [$class, $field, $target, $nullable]) {
    $attribute = MetaModel::GetAttributeDef($class, $field);
    if (!($attribute instanceof AttributeExternalKey)
        || $attribute->GetTargetClass() !== $target || $attribute->IsNullAllowed() !== $nullable) {
        throw new RuntimeException("Unexpected compiled relation: $class.$field");
    }
}
foreach ([
    'CloudDatabaseService' => ['provider_id', 'provider_resource_id', 'engine', 'dns_name', 'location_id', 'softwares_list', 'cloud_lan_id', $hasBridge ? 'ipaddress_id' : 'address',
        'backup_location', 'backup_retention_days', 'snapshot_hours_utc',
        'business_criticity', 'move2production', 'description', 'groups_list', 'contacts_list', 'documents_list', 'applicationsolution_list'],
    'Cloud' => ['cloud_block_volumes_list'],
    'CloudBlockVolume' => ['cloud_id', 'provider_resource_id', 'capacity_gb', 'storage_class', 'backup_unit_id', 'virtualmachines_list'],
    'CloudBackupUnit' => ['email', 'volumes_list', 'provider_resource_id', 'status', 'business_criticity', 'move2production',
        'description', 'groups_list', 'contacts_list', 'documents_list', 'applicationsolution_list'],
    'VirtualMachine' => ['logicalinterface_list', 'cloud_block_volumes_list'],
    'LogicalInterface' => ['cloud_lan_id', 'provider_resource_id'],
    'CloudLan' => ['logical_interfaces_list', 'database_services_list', 'cross_connect_id'],
    'CloudPrivateCrossConnect' => ['provider_resource_id', 'status', 'lans_list', 'business_criticity', 'move2production',
        'description', 'groups_list', 'contacts_list', 'documents_list', 'applicationsolution_list'],
] as $class => $fields) {
    $form = MetaModel::FlattenZList(MetaModel::GetZListItems($class, 'details'));
    if (array_diff($fields, $form)) {
        throw new RuntimeException("The $class details must expose its Cloud inventory fields and relationships.");
    }
}
$classicAddress = $hasBridge ? 'ip_address_id' : 'ip_address';
if (MetaModel::IsValidAttCode('CloudClassicLoadBalancer', $hasBridge ? 'ip_address' : 'ip_address_id')) {
    throw new RuntimeException('Only the address representation for the installed profile may exist.');
}
foreach (['LogicalInterface' => ['classic_load_balancers_list'], 'Cloud' => ['cloud_network_resources_list'],
    'CloudClassicLoadBalancer' => ['logicalinterfaces_list', 'status', 'dhcp', $classicAddress]] as $class => $fields) {
    if (array_diff($fields, MetaModel::FlattenZList(MetaModel::GetZListItems($class, 'details')))) {
        throw new RuntimeException("Missing classic load balancer fields on $class.");
    }
}
$nicDetails = MetaModel::GetZListItems('LogicalInterface', 'details');
foreach (['security_groups_list', 'firewall_rules_list'] as $tab) {
    if (!in_array($tab, $nicDetails, true)) {
        throw new RuntimeException("Missing LogicalInterface detail tab: $tab.");
    }
}
$providerNicId = MetaModel::GetAttributeDef('LogicalInterface', 'provider_resource_id');
if (!$providerNicId instanceof AttributeString || !$providerNicId->IsNullAllowed()) {
    throw new RuntimeException('The interface provider ID must be optional.');
}
if (isset($installed['teemip-config-mgmt-adaptor'])) {
    $addresses = MetaModel::GetAttributeDef('LogicalInterface', 'ip_list');
    if (!$addresses instanceof AttributeLinkedSetIndirect || $addresses->GetLinkedClass() !== 'lnkIPInterfaceToIPAddress'
        || $addresses->GetExtKeyToMe() !== 'ipinterface_id' || $addresses->GetExtKeyToRemote() !== 'ipaddress_id'
        || MetaModel::GetAttributeOrigin('LogicalInterface', 'ip_list') !== 'IPInterface') {
        throw new RuntimeException('The interface must inherit its native TeemIP address list from IPInterface.');
    }
} elseif (!(MetaModel::GetAttributeDef('LogicalInterface', 'ipaddress') instanceof AttributeIPAddress)) {
    throw new RuntimeException('The interface must expose the native IPv4 address field on Bare.');
}

foreach (['name', 'publisher', 'version', 'image'] as $field) {
    if (MetaModel::GetAttributeDef('ContainerImage', $field)->IsNullAllowed()) {
        throw new RuntimeException("Expected mandatory ContainerImage field: $field");
    }
}
if (!MetaModel::IsAbstract('CloudNetworkResource') || MetaModel::GetParentPersistentClass('CloudNetworkResource') !== 'FunctionalCI') {
    throw new RuntimeException('CloudNetworkResource must be an abstract FunctionalCI.');
}
$endpoint = $hasBridge ? 'public_endpoint_id' : 'public_endpoint';
$cloudCis = [
    'CloudLan' => ['public'],
    'CloudClassicLoadBalancer' => [],
    'CloudNatGateway' => [],
    'CloudManagedLoadBalancer' => ['listener_lan_id', 'backend_lan_id'],
    'CloudNetworkLoadBalancer' => ['listener_lan_id', 'backend_lan_id'],
    'CloudApplicationLoadBalancer' => ['listener_lan_id', 'backend_lan_id'],
    'CloudVpnGateway' => [$endpoint],
    'CloudIpsecGateway' => [$endpoint, 'ike_version'],
    'CloudWireGuardGateway' => [$endpoint, 'listen_port'],
];
foreach ($cloudCis as $class => $specifics) {
    $expectedParent = match ($class) {
        'CloudIpsecGateway', 'CloudWireGuardGateway' => 'CloudVpnGateway',
        'CloudNetworkLoadBalancer', 'CloudApplicationLoadBalancer' => 'CloudManagedLoadBalancer',
        default => 'CloudNetworkResource',
    };
    if (MetaModel::GetParentPersistentClass($class) !== $expectedParent || !MetaModel::IsObsoletable($class)) {
        throw new RuntimeException("Unexpected network resource parent or lifecycle on $class.");
    }
    foreach (['cloud_id', 'cloud_name', 'provider_resource_id', 'status'] as $field) {
        if (MetaModel::GetAttributeOrigin($class, $field) !== 'CloudNetworkResource') {
            throw new RuntimeException("$class must inherit $field from CloudNetworkResource.");
        }
    }
    if (!MetaModel::IsAbstract($class)) {
        $state = MetaModel::GetAttributeDef($class, 'status');
        $states = array_keys($state->GetAllowedValues());
        sort($states);
        if (!($state instanceof \AttributeEnum) || $state->IsNullAllowed()
            || $states !== ['implementation', 'obsolete', 'production']
            || MetaModel::NewObject($class)->Get('status') !== 'implementation') {
            throw new RuntimeException("Unexpected required status enum or default for $class.");
        }
    }
    $form = MetaModel::GetZListItems($class, 'details');
    $baseInfo = $form['col:col1']['fieldset:ConfigMgmt:baseinfo'] ?? [];
    $moreInfo = $form['col:col1']['fieldset:Virtualization:moreinfo'] ?? [];
    $dates = $form['col:col2']['fieldset:ConfigMgmt:dates'] ?? [];
    $otherInfo = $form['col:col2']['fieldset:ConfigMgmt:otherinfo'] ?? [];
    if (array_diff(['name', 'org_id', 'status', 'business_criticity'], $baseInfo)
        || array_diff(['cloud_id', 'provider_resource_id', ...$specifics], $moreInfo)
        || !in_array('move2production', $dates, true) || array_diff(['description', 'groups_list'], $otherInfo)
        || array_diff(['contacts_list', 'documents_list', 'applicationsolution_list'], array_filter($form, 'is_string'))) {
        throw new RuntimeException("Unexpected compiled details layout for $class.");
    }
    $search = MetaModel::GetZListItems($class, 'standard_search');
    $defaultSearch = MetaModel::GetZListItems($class, 'default_search');
    $list = MetaModel::GetZListItems($class, 'list');
    $common = ['org_id', 'business_criticity', 'move2production', 'cloud_id', 'provider_resource_id', 'status'];
    if (array_diff(['name', ...$common], $search) || array_diff(['friendlyname', 'org_id', 'cloud_id', 'status'], $defaultSearch)
        || array_diff($common, $list)) {
        throw new RuntimeException("Incomplete compiled search or list layout for $class.");
    }
    if (in_array($endpoint, $specifics, true)) {
        $otherEndpoint = $hasBridge ? 'public_endpoint' : 'public_endpoint_id';
        if (!in_array($endpoint, $list, true) || in_array($endpoint, $search, true)
            || in_array($otherEndpoint, $list, true) || in_array($otherEndpoint, MetaModel::FlattenZList($form), true)) {
            throw new RuntimeException("The $class views must use the endpoint for the installed modules.");
        }
    }
    if (array_diff($specifics, [$endpoint], $search)
        || array_diff($specifics, ['ike_version', 'listen_port'], $list)) {
        throw new RuntimeException("Missing class-specific search criteria or columns for $class.");
    }
}
$vmId = MetaModel::GetAttributeDef('VirtualMachine', 'provider_resource_id');
$vmFields = MetaModel::FlattenZList(MetaModel::GetZListItems('VirtualMachine', 'details'));
if (!($vmId instanceof AttributeString) || !$vmId->IsNullAllowed() || !in_array('provider_resource_id', $vmFields, true)
    || (string) MetaModel::NewObject('VirtualMachine')->Get('provider_resource_id') !== '') {
    throw new RuntimeException('A reserved VM must expose an empty, optional provider resource ID.');
}
echo "Compiled core and installed extension contracts passed.\n";

$provider = MetaModel::NewObject('Organization');
$provider->Set('name', 'Example cloud provider');
$provider->DBInsert();
$providerId = $provider->GetKey();
$details = MetaModel::FlattenZList(MetaModel::GetZListItems('Cloud', 'details'));
$networkTabs = array_filter(
    $details,
    /**
     * Select Cloud detail tabs that link to CloudNetworkResource or one of its subclasses.
     *
     * @param string $code Cloud attribute code from the flattened details presentation.
     * @return bool True when the attribute is a linked set targeting the network resource hierarchy.
     */
    static function (string $code): bool {
        $field = MetaModel::GetAttributeDef('Cloud', $code);
        return $field instanceof \AttributeLinkedSet && is_a($field->GetLinkedClass(), 'CloudNetworkResource', true);
    }
);
if (array_values($networkTabs) !== ['cloud_network_resources_list']
    || array_values(MetaModel::GetZListItems('CloudNetworkResource', 'list')) !== ['finalclass']
    || !in_array('provider_resource_id', $details, true)
    || in_array('ip_objects_list', $details, true) !== $hasBridge
    || MetaModel::IsValidAttCode('Cloud', 'ip_objects_list') !== $hasBridge
    || MetaModel::IsValidClass('lnkCloudToIPObject') !== $hasBridge) {
    throw new RuntimeException('The compiled Cloud fields and details form must match the installed modules.');
}
if (MetaModel::IsValidClass('lnkCloudLanToIPSubnet') !== $hasBridge
    || MetaModel::IsValidAttCode('CloudLan', 'ip_subnets_list') !== $hasBridge
    || in_array('ip_subnets_list', MetaModel::FlattenZList(MetaModel::GetZListItems('CloudLan', 'details')), true) !== $hasBridge) {
    throw new RuntimeException('The LAN subnet tab and its membership class must follow bridge installation.');
}
$cloud = MetaModel::NewObject('Cloud');
$cloud->Set('name', 'Inventory test VDC');
$cloud->Set('org_id', $providerId);
$cloud->DBInsert();
$cloud->Reload();
if ((string) $cloud->Get('provider_resource_id') !== '') {
    throw new RuntimeException('A new Cloud must keep an empty provider resource ID by default.');
}

$uuid = '6d947532-5782-48f4-a69a-e8858ce91871';
$cloud->Set('provider_resource_id', $uuid);
$cloud->DBUpdate();
$cloud->Reload();
if ($cloud->Get('provider_resource_id') !== $uuid) {
    throw new RuntimeException('Cloud provider resource ID did not survive the database round trip.');
}
if ($hasBridge) {
    if ($cloud->Get('ip_objects_list')->Count() !== 0) {
        throw new RuntimeException('A new Cloud must start with an empty IP object list.');
    }
    $families = ['IPv4' => ['192.0.2.0', '192.0.2.255', '255.255.255.128']];
    if ($hasIpv6) {
        $families['IPv6'] = ['2001:db8:abcd:1200::', '2001:db8:abcd:12ff:ffff:ffff:ffff:ffff', 64];
    }
    $links = [];
    $subnets = [];
    $hostIds = [];
    foreach ($families as $family => [$start, $end, $mask]) {
        $block = MetaModel::NewObject($family . 'Block');
        $block->Set('org_id', $providerId);
        $block->Set('name', "Test $family block");
        $block->Set('firstip', $start);
        $block->Set('lastip', $end);
        $block->DBInsert();
        $subnet = MetaModel::NewObject($family . 'Subnet');
        $subnet->Set('org_id', $providerId);
        $subnet->Set('name', "Test $family subnet");
        $subnet->Set('block_id', $block->GetKey());
        $subnet->Set('ip', $start);
        $subnet->Set('mask', $mask);
        $subnet->DBInsert();
        $subnets[] = $subnet;
        if (!in_array('cloud_lans_list', MetaModel::FlattenZList(MetaModel::GetZListItems(get_class($subnet), 'details')), true)) {
            throw new RuntimeException("The $family subnet details must expose its Cloud LANs.");
        }
        $hosts = $family === 'IPv4' ? ['192.0.2.10', '192.0.2.11', '192.0.2.12'] : ['2001:db8:abcd:1200::11'];
        foreach ($hosts as $host) {
            $address = MetaModel::NewObject($family . 'Address');
            $address->Set('org_id', $providerId);
            $address->Set('subnet_id', $subnet->GetKey());
            $address->Set('ip', $host);
            $address->DBInsert();
            $hostIds[$host] = $address->GetKey();
        }
        foreach ([$block, $subnet] as $target) {
            $link = MetaModel::NewObject('lnkCloudToIPObject');
            $link->Set('cloud_id', $cloud->GetKey());
            $link->Set('ipobject_id', $target->GetKey());
            $link->DBInsert();
            $links[$target->GetKey()] = $link;
        }
    }
    $allowed = MetaModel::GetAllowedValuesAsObjectSet('lnkCloudToIPObject', 'ipobject_id');
    $candidates = $allowed->GetColumnAsArray('finalclass');
    if (array_diff_key($links, $candidates) || array_intersect_key($candidates, array_flip($hostIds))) {
        throw new RuntimeException('The IP object selector must offer blocks and subnets and exclude individual addresses.');
    }
    foreach ($candidates as $class) {
        if (!is_subclass_of($class, 'IPBlock') && !is_subclass_of($class, 'IPSubnet')) {
            throw new RuntimeException("Unexpected class in the IP object selector: $class");
        }
    }
    $cloud->Reload();
    $set = $cloud->Get('ip_objects_list');
    $ids = $set->GetColumnAsArray('ipobject_id', false);
    if (count($ids) !== count($links) || array_diff(array_keys($links), $ids)) {
        throw new RuntimeException('The Cloud list must retain every linked block and subnet.');
    }
    $first = reset($links);
    if (MetaModel::IsValidAttCode('lnkCloudToIPObject', 'source_key')) {
        throw new RuntimeException('The compiled Cloud IP object link still exposes an import marker.');
    }
    $duplicate = MetaModel::NewObject('lnkCloudToIPObject');
    $duplicate->Set('cloud_id', $cloud->GetKey());
    $duplicate->Set('ipobject_id', $first->Get('ipobject_id'));
    if ($duplicate->CheckToWrite()[0]) {
        throw new RuntimeException('A Cloud cannot have the same IP object twice.');
    }
    $first->DBDelete();
    $cloud->Reload();
    if ($cloud->Get('ip_objects_list')->Count() !== count($links) - 1
        || MetaModel::GetObject('IPObject', array_key_first($links), false) === null) {
        throw new RuntimeException('Unlinking must preserve the IP object and the remaining links.');
    }
}
echo "Cloud inventory and optional IP block and subnet relations passed.\n";

$secondCloud = MetaModel::NewObject('Cloud');
$secondCloud->Set('name', 'Second VDC for LAN inventory');
$secondCloud->Set('org_id', $providerId);
$secondCloud->DBInsert();
$sharedNetworkId = '1';
$sameNumberLanIds = [];
foreach ([$cloud, $secondCloud] as $parent) {
    $lan = MetaModel::NewObject('CloudLan');
    $lan->Set('cloud_id', $parent->GetKey());
    $lan->Set('org_id', $parent->Get('org_id'));
    $lan->Set('provider_resource_id', $sharedNetworkId);
    $lan->Set('name', 'Shared LAN name');
    $lan->Set('public', $parent === $secondCloud);
    $lan->DBInsert();
    $sameNumberLanIds[] = (int) $lan->GetKey();
    $parent->Reload();
    if ($parent->Get('cloud_network_resources_list')->GetColumnAsArray('finalclass') != [$lan->GetKey() => 'CloudLan']) {
        throw new RuntimeException('The initial network resource list must contain exactly the LAN belonging to its Cloud.');
    }
    $lan->Reload();
    if ((bool) $lan->Get('public') !== ($parent === $secondCloud)) {
        throw new RuntimeException('The LAN public flag did not survive the database round trip.');
    }
    if ($lan->Get('status') !== 'implementation' || $lan->IsObsolete()) {
        throw new RuntimeException('A manually created LAN must start in implementation.');
    }
}
$farm = MetaModel::NewObject('Farm');
$farm->Set('name', 'Non-cloud fixture host');
$farm->Set('org_id', $providerId);
$farm->DBInsert();
$lanInterfaces = [];
$selector = MetaModel::GetAttributeDef('LogicalInterface', 'cloud_lan_id');
foreach ([[$cloud, [$sameNumberLanIds[0]]], [$secondCloud, [$sameNumberLanIds[1]]], [$farm, []]] as [$host, $expected]) {
    $vm = MetaModel::NewObject('VirtualMachine');
    $vm->Set('name', 'Interface VM on '.$host->Get('name'));
    $vm->Set('org_id', $providerId);
    $vm->Set('virtualhost_id', $host->GetKey());
    $vm->DBInsert();
    $nic = MetaModel::NewObject('LogicalInterface');
    $nic->Set('name', 'Interface on '.$vm->GetName());
    $nic->Set('virtualmachine_id', $vm->GetKey());
    $choices = $selector->GetAllowedValuesAsObjectSet(['this' => $nic])->GetColumnAsArray('id');
    if (array_map('intval', array_values($choices)) !== $expected) {
        throw new RuntimeException('An interface LAN selector must follow its VM to exactly its owning Cloud.');
    }
    if ($expected !== []) {
        $nic->Set('cloud_lan_id', $expected[0]);
        $lanInterfaces[$expected[0]] = $nic;
    }
    $nic->DBInsert();
}
if ($nic->Get('cloud_lan_id') != 0 || (string) $nic->Get('provider_resource_id') !== '') {
    throw new RuntimeException('A manual interface on a non-Cloud host must be able to leave Cloud fields empty.');
}
$gatewayIds = [];
foreach ([$cloud, $secondCloud] as $parent) {
    $gateway = MetaModel::NewObject('CloudNatGateway');
    $gateway->Set('cloud_id', $parent->GetKey());
    $gateway->Set('org_id', $parent->Get('org_id'));
    $gateway->Set('provider_resource_id', $sharedNetworkId);
    $gateway->Set('name', 'Egress');
    if (!$gateway->CheckToWrite()[0]) {
        throw new RuntimeException('A NAT gateway can use the same provider resource ID as a LAN in its Cloud.');
    }
    $gateway->DBInsert();
    $gateway->Set('name', 'Renamed gateway');
    $gateway->DBUpdate();
    $parent->Reload();
    $gatewayIds[$parent->GetKey()] = $gateway->GetKey();
    $children = $parent->Get('cloud_network_resources_list');
    $names = $children->GetColumnAsArray('name');
    if ($children->Count() !== 2 || ($names[$gateway->GetKey()] ?? null) !== 'Renamed gateway'
        || array_unique($children->GetColumnAsArray('provider_resource_id', false)) !== [$sharedNetworkId]) {
        throw new RuntimeException('The Cloud resource tab must distinguish a renamed NAT gateway and a LAN with the same provider ID.');
    }
}
$vpnGateways = [];
foreach ([[$cloud, 'CloudIpsecGateway'], [$secondCloud, 'CloudWireGuardGateway']] as [$parent, $vpnClass]) {
    $vpn = MetaModel::NewObject($vpnClass);
    $vpn->Set('cloud_id', $parent->GetKey());
    $vpn->Set('org_id', $providerId);
    $vpn->Set('name', 'VPN identity fixture');
    $vpn->Set('provider_resource_id', 'vpn-1');
    $vpn->DBInsert();
    $vpnGateways[] = $vpn;
}
foreach (['CloudIpsecGateway', 'CloudWireGuardGateway'] as $vpnClass) {
    $duplicateVpn = MetaModel::NewObject($vpnClass);
    $duplicateVpn->Set('cloud_id', $cloud->GetKey());
    $duplicateVpn->Set('org_id', $providerId);
    $duplicateVpn->Set('name', 'Different gateway name');
    $duplicateVpn->Set('provider_resource_id', 'vpn-1');
    if ($duplicateVpn->CheckToWrite()[0] || MetaModel::GetReconcKeys($vpnClass) !== ['cloud_id', 'provider_resource_id']
        || MetaModel::IsValidAttCode($vpnClass, 'protocol')) {
        throw new RuntimeException("Expected a unique Cloud and provider resource ID across VPN classes for $vpnClass.");
    }
}
if (!MetaModel::IsAbstract('CloudVpnGateway') || MetaModel::IsValidAttCode('CloudIpsecGateway', 'interface_addresses_list')
    || MetaModel::IsValidAttCode('CloudIpsecGateway', 'listen_port') || MetaModel::IsValidAttCode('CloudWireGuardGateway', 'ike_version')
    || MetaModel::GetAttributeDef('CloudVpnGatewayInterfaceAddress', 'vpn_gateway_id')->GetTargetClass() !== 'CloudWireGuardGateway') {
    throw new RuntimeException('Unexpected VPN subtype fields or WireGuard interface target.');
}

foreach (['CloudIpsecTunnel', 'CloudWireGuardPeer'] as $index => $connectionClass) {
    $owningGateway = $vpnGateways[$index];
    $otherVpnGateway = $vpnGateways[1 - $index];
    $connection = MetaModel::NewObject($connectionClass);
    $connection->Set('name', 'Branch office');
    $connection->Set('provider_resource_id', '551be47c-6e8d-4c79-8b16-0672160fcc7b');
    $connection->Set('remote_cidrs', '198.51.100.0/24');
    $connection->Set('vpn_gateway_id', $otherVpnGateway->GetKey());
    if ($connection->CheckToWrite()[0]) {
        throw new RuntimeException("$connectionClass accepted a gateway of the wrong protocol.");
    }

    $connection->Set('vpn_gateway_id', $owningGateway->GetKey());
    if ($connectionClass === 'CloudIpsecTunnel') {
        $connection->Set('local_cidrs', '192.0.2.0/24');
    } else {
        $connection->Set('endpoint_port', 65536);
        if ($connection->CheckToWrite()[0]) {
            throw new RuntimeException('WireGuard peer accepted an out-of-range endpoint port.');
        }
        $connection->Set('endpoint_port', null);
    }
    $connection->DBInsert();
    $owningGateway->Reload();
    if ($owningGateway->Get('connections_list')->GetColumnAsArray('id', false) != [$connection->GetKey()]) {
        throw new RuntimeException("Unexpected connections on the $connectionClass gateway.");
    }
    $down = MetaModel::GetRelatedObjectsDown('impacts', [$owningGateway], 1)->GetObjectsByClass()[$connectionClass] ?? [];
    $up = MetaModel::GetRelatedObjectsUp('impacts', [$connection], 1)->GetObjectsByClass()[get_class($owningGateway)] ?? [];
    if (count($down) !== 1 || $down[0]->GetKey() != $connection->GetKey()
        || count($up) !== 1 || $up[0]->GetKey() != $owningGateway->GetKey()) {
        throw new RuntimeException("Missing gateway impact or dependency for $connectionClass.");
    }
}

$duplicateGateway = MetaModel::NewObject('CloudNatGateway');
$duplicateGateway->Set('name', 'Different gateway name');
$duplicateGateway->Set('org_id', $providerId);
$duplicateGateway->Set('provider_resource_id', $sharedNetworkId);
$duplicateGateway->Set('cloud_id', $cloud->GetKey());
if ($duplicateGateway->CheckToWrite()[0]) {
    throw new RuntimeException('Two NAT gateways in the same Cloud cannot share a provider resource ID.');
}

$duplicate = MetaModel::NewObject('CloudLan');
$duplicate->Set('name', 'Different display name');
$duplicate->Set('org_id', $providerId);
$duplicate->Set('provider_resource_id', $sharedNetworkId);
$duplicate->Set('cloud_id', $cloud->GetKey());
if ($duplicate->CheckToWrite()[0]) {
    throw new RuntimeException('The same LAN ID cannot be reused in the same Cloud.');
}
echo "VDC-scoped LAN identity, visibility and reverse relation passed.\n";

// The last gateway and LAN above both belong to the second Cloud.
$attachment = MetaModel::NewObject('CloudNatGatewayLan');
$attachment->Set('nat_gateway_id', $gateway->GetKey());
$attachment->Set('cloud_lan_id', $lan->GetKey());
$attachment->DBInsert();
$gateway->Reload();
if ($gateway->Get('lan_attachments_list')->Count() !== 1) {
    throw new RuntimeException('A gateway must list its own LAN attachment.');
}
foreach (['CloudNatGatewayLanAddress', 'CloudNatGatewayPublicAddress', 'CloudDatabaseService'] as $class) {
    if (MetaModel::IsValidAttCode($class, 'ipaddress_id') !== $hasBridge
        || MetaModel::IsValidAttCode($class, 'address') === $hasBridge) {
        throw new RuntimeException("$class must expose exactly one host address field for this installation.");
    }
}
foreach (['CloudNatGatewayLanAddress', 'CloudNetworkLoadBalancerBackendAddress', 'CloudVpnGatewayLanAddress',
    'CloudVpnGatewayInterfaceAddress', 'CloudDatabaseService'] as $class) {
    if (MetaModel::IsValidAttCode($class, 'prefix_length')) {
        throw new RuntimeException("Unexpected network prefix on the host address of $class.");
    }
}
$hostField = $hasBridge ? 'ipaddress_id' : 'address';
$secondHost = (!$hasBridge || $hasIpv6) ? '2001:db8:abcd:1200::11' : '192.0.2.12';
foreach (['192.0.2.11', $secondHost] as $host) {
    $hostValue = $hasBridge ? $hostIds[$host] : $host;
    $assignment = MetaModel::NewObject('CloudNatGatewayLanAddress');
    $assignment->Set('attachment_id', $attachment->GetKey());
    $assignment->Set($hostField, $hostValue);
    $assignment->DBInsert();
    $assignment->Reload();
    if ((string) $assignment->Get($hostField) !== (string) $hostValue) {
        throw new RuntimeException('The gateway LAN address must survive a round trip.');
    }
}
$attachment->Reload();
if ($attachment->Get('addresses_list')->Count() !== 2) {
    throw new RuntimeException('The attachment must retain both host assignments.');
}
echo "Gateway LAN attachments and address assignments passed.\n";

$public = MetaModel::NewObject('CloudNatGatewayPublicAddress');
$public->Set('nat_gateway_id', $gateway->GetKey());
$publicHost = $hasBridge ? $hostIds['192.0.2.10'] : '192.0.2.10';
$public->Set($hostField, $publicHost);
$public->DBInsert();
$public->Reload();
$gateway->Reload();
if ((string) $public->Get($hostField) !== (string) $publicHost || $gateway->Get('public_addresses_list')->Count() !== 1) {
    throw new RuntimeException('A gateway must retain its public host address.');
}
$duplicate = MetaModel::NewObject('CloudNatGatewayPublicAddress');
$duplicate->Set('nat_gateway_id', $gateway->GetKey());
$duplicate->Set($hostField, $publicHost);
if ($duplicate->CheckToWrite()[0]) {
    throw new RuntimeException('Two public address assignments on a gateway cannot share a host address.');
}
echo "Public NAT gateway address identity and ownership passed.\n";

$otherGateway = MetaModel::GetObject('CloudNatGateway', $gatewayIds[$cloud->GetKey()]);
$otherPublic = MetaModel::NewObject('CloudNatGatewayPublicAddress');
$otherPublic->Set('nat_gateway_id', $otherGateway->GetKey());
$otherPublic->Set($hostField, $hasBridge ? $hostIds['192.0.2.11'] : '192.0.2.11');
$otherPublic->DBInsert();

/**
 * Build an unsaved outbound TCP rule for NAT validation tests.
 *
 * @param int $gatewayId ID of the NAT gateway to assign to the rule.
 * @param int $addressId ID of the public address assignment to validate against that gateway.
 * @return \DBObject Unsaved CloudNatGatewayRule, ready for validation or insertion.
 * @throws \CoreException If iTop cannot instantiate the rule or set a fixture attribute.
 */
function newNatRule(int $gatewayId, int $addressId): \DBObject
{
    $rule = MetaModel::NewObject('CloudNatGatewayRule');
    $rule->Set('nat_gateway_id', $gatewayId);
    $rule->Set('provider_resource_id', '50ea463c-4535-4476-93ea-3b620e5543a3');
    $rule->Set('name', 'Outbound TCP');
    $rule->Set('public_address_id', $addressId);
    $rule->Set('protocol', 'tcp');
    $rule->Set('source_cidr', '192.0.2.0/24');
    return $rule;
}

$gatewayId = (int) $gateway->GetKey();
$publicId = (int) $public->GetKey();
$rule = newNatRule($gatewayId, $publicId);
$rule->DBInsert();
$rule->Reload();
$gateway->Reload();
$selectable = MetaModel::GetAttributeDef('CloudNatGatewayRule', 'public_address_id')
    ->GetAllowedValuesAsObjectSet(['this' => $rule])->GetColumnAsArray('id');
if (array_map('intval', array_values($selectable)) !== [$publicId]
    || (int) $gateway->Get('rules_list')->Fetch()->GetKey() !== (int) $rule->GetKey()
    || $rule->Get('rule_type') !== 'snat'
    || MetaModel::GetReconcKeys('CloudNatGatewayRule') !== ['nat_gateway_id', 'provider_resource_id']) {
    throw new RuntimeException('Each NAT rule must be scoped to its gateway in the list, address picker and reconciliation.');
}
if (newNatRule($gatewayId, $publicId)->CheckToWrite()[0]
    || !newNatRule((int) $otherGateway->GetKey(), (int) $otherPublic->GetKey())->CheckToWrite()[0]) {
    throw new RuntimeException('A NAT rule provider ID must be unique within its gateway.');
}
$public->Set('nat_gateway_id', $otherGateway->GetKey());
if ($public->CheckToWrite()[0]) {
    throw new RuntimeException('A referenced translation address must stay on the gateway of its NAT rule.');
}
$public->Reload();
foreach (['destination_port_start', 'destination_port_end'] as $field) {
    $pattern = MetaModel::GetAttributeDef('CloudNatGatewayRule', $field)->GetValidationPattern();
    foreach (['https', '1.5', '1e3'] as $input) {
        if (preg_match('/'.$pattern.'/', $input)) {
            throw new RuntimeException("Invalid integer input accepted by the NAT port field $field.");
        }
    }
}
foreach ([[null, null], [0, null], [null, 0], [0, 65535], [443, 443], [null, null]] as [$start, $end]) {
    $rule->Set('destination_port_start', $start);
    $rule->Set('destination_port_end', $end);
    $rule->DBUpdate();
    $rule->Reload();
    if ($rule->Get('destination_port_start') !== $start || $rule->Get('destination_port_end') !== $end) {
        throw new RuntimeException('Each destination port must retain its exact value after an iTop write, including zero and empty.');
    }
}
foreach ([
    [['source_cidr' => '192.0.2.0'], false],
    [['source_cidr' => '192.0.2.0/33'], false],
    [['destination_cidr' => '2001:db8::/129'], false],
    [['source_cidr' => '::/0', 'destination_cidr' => '2001:db8::1/128'], true],
    [['public_address_id' => $otherPublic->GetKey()], false],
    [['destination_port_start' => 65536], false],
    [['destination_port_end' => '-1'], false],
    [['destination_port_start' => -1], false],
    [['destination_port_end' => '65536'], false],
    [['destination_port_start' => 443, 'destination_port_end' => 80], false],
    [['destination_port_start' => 0], true],
    [['destination_port_end' => 65535], true],
    [['protocol' => 'icmp'], true],
    [['protocol' => 'icmp', 'destination_port_start' => 0], false],
] as [$values, $expected]) {
    $candidate = newNatRule($gatewayId, $publicId);
    $candidate->Set('provider_resource_id', 'fb725df2-d3e1-4f15-96ea-455f345ec977');
    foreach ($values as $code => $value) {
        $candidate->Set($code, $value);
    }
    if ($candidate->CheckToWrite()[0] !== $expected) {
        throw new RuntimeException('Unexpected NAT rule check result for '.json_encode($values, JSON_THROW_ON_ERROR));
    }
}
echo "NAT rules, scoped translation addresses, network filters and ports passed.\n";

// Exercise the native one-hop impact graph with two VDCs that reuse a LAN ID.
require_once $root . 'core/simplegraph.class.inc.php';
require_once $root . 'core/relationgraph.class.inc.php';

/**
 * Compare the one-hop Cloud and CloudNetworkResource neighbours of a fixture by ID.
 *
 * @param \DBObject $source Object from which to traverse the native impacts relation.
 * @param bool $down True to follow downstream impacts, false to follow upstream dependencies.
 * @param list<\DBObject> $expected Expected neighbours in that direction, in any order.
 * @return void
 * @throws RuntimeException If the actual and expected sets of neighbour IDs differ.
 */
function assertNetworkNeighbours(\DBObject $source, bool $down, array $expected): void
{
    $graph = $down ? MetaModel::GetRelatedObjectsDown('impacts', [$source], 1)
        : MetaModel::GetRelatedObjectsUp('impacts', [$source], 1);
    $actual = [];
    foreach ($graph->GetObjectsByClass() as $objects) {
        foreach ($objects as $object) {
            if (($object instanceof \CloudNetworkResource || $object instanceof \Cloud)
                && $object->GetKey() !== $source->GetKey()) {
                $actual[] = (int) $object->GetKey();
            }
        }
    }
    $ids = array_map(
        /**
         * Extract the integer ID of an expected Cloud neighbour.
         *
         * @param \DBObject $object Expected object in the one-hop impacts graph.
         * @return int Persistent iTop object ID.
         */
        static fn ($object): int => (int) $object->GetKey(),
        $expected
    );
    sort($actual);
    sort($ids);
    if ($ids !== $actual) {
        throw new RuntimeException('Unexpected network neighbours for ' . $source->GetName() . ' (' . ($down ? 'down' : 'up') . ').');
    }
}

// Check the forward and reverse associations for both address families and two LANs that share their local ID.
if ($hasBridge) {
    foreach ($sameNumberLanIds as $lanId) {
        $network = MetaModel::GetObject('CloudLan', $lanId);
        foreach ($subnets as $subnet) {
            $pair = MetaModel::NewObject('lnkCloudLanToIPSubnet');
            $pair->Set('cloudlan_id', $lanId);
            $pair->Set('ipsubnet_id', $subnet->GetKey());
            $pair->DBInsert();
        }
        $network->Reload();
        $members = $network->Get('ip_subnets_list')->GetColumnAsArray('ipsubnet_id', false);
        $down = MetaModel::GetRelatedObjectsDown('impacts', [$network], 1)->GetObjectsByClass();
        if (count($members) !== count($subnets)) {
            throw new RuntimeException('The LAN must retain each linked IP subnet.');
        }
        foreach ($subnets as $subnet) {
            $nodes = $down[get_class($subnet)] ?? [];
            if (!in_array($subnet->GetKey(), $members) || count($nodes) !== 1 || $nodes[0]->GetKey() != $subnet->GetKey()) {
                throw new RuntimeException('The LAN tab and impact graph must include each subnet.');
            }
        }
    }
    foreach ($subnets as $subnet) {
        $subnet->Reload();
        $lanIds = $subnet->Get('cloud_lans_list')->GetColumnAsArray('cloudlan_id', false);
        $up = MetaModel::GetRelatedObjectsUp('impacts', [$subnet], 1)->GetObjectsByClass()['CloudLan'] ?? [];
        $parentIds = array_map(
            /**
             * Read the key of a Cloud LAN in the subnet's upstream impacts graph.
             *
             * @param \CloudLan $parent LAN linked to the subnet.
             * @return int|string Persistent LAN key as returned by iTop.
             */
            static fn ($parent) => $parent->GetKey(),
            $up
        );
        if (count($lanIds) !== 2 || count($parentIds) !== 2 || array_diff($sameNumberLanIds, $lanIds)
            || array_diff($sameNumberLanIds, $parentIds)) {
            throw new RuntimeException('Both linked LANs must appear in the subnet tab and its upstream graph.');
        }
    }
    $duplicate = MetaModel::NewObject('lnkCloudLanToIPSubnet');
    $duplicate->Set('cloudlan_id', $pair->Get('cloudlan_id'));
    $duplicate->Set('ipsubnet_id', $pair->Get('ipsubnet_id'));
    if ($duplicate->CheckToWrite()[0]) {
        throw new RuntimeException('The LAN and subnet must form a unique pair.');
    }
    $pair->DBDelete();
    $subnet->Reload();
    $network->Reload();
    if ($subnet->Get('cloud_lans_list')->Count() !== 1 || $network->Get('ip_subnets_list')->Count() !== count($subnets) - 1) {
        throw new RuntimeException('Unlinking must preserve both endpoints and their other memberships.');
    }
    echo "Cloud LAN and subnet tabs, membership identity and impact relationships passed.\n";
}

// A VM impacts each of its own interfaces. The reverse graph resolves the same parent.
$downstream = MetaModel::GetRelatedObjectsDown('impacts', [$vm], 1)->GetObjectsByClass();
$upstream = MetaModel::GetRelatedObjectsUp('impacts', [$nic], 1)->GetObjectsByClass();
if (count($downstream['LogicalInterface'] ?? []) !== 1 || $downstream['LogicalInterface'][0]->GetKey() != $nic->GetKey()
    || count($upstream['VirtualMachine'] ?? []) !== 1 || $upstream['VirtualMachine'][0]->GetKey() != $vm->GetKey()) {
    throw new RuntimeException('The VM and its logical interface must be direct impact neighbours in both directions.');
}

if (!empty($upstream['CloudLan'])) {
    throw new RuntimeException('An interface without a LAN must have no upstream Cloud LAN.');
}
foreach ($lanInterfaces as $lanId => $interface) {
    $network = MetaModel::GetObject('CloudLan', $lanId);
    $down = MetaModel::GetRelatedObjectsDown('impacts', [$network], 1)->GetObjectsByClass()['LogicalInterface'] ?? [];
    $up = MetaModel::GetRelatedObjectsUp('impacts', [$interface], 1)->GetObjectsByClass()['CloudLan'] ?? [];
    if (count($down) !== 1 || $down[0]->GetKey() != $interface->GetKey()
        || count($up) !== 1 || $up[0]->GetKey() != $lanId) {
        throw new RuntimeException('LAN impact neighbours must follow the interface assignment within its Cloud.');
    }
}

$backend = MetaModel::NewObject('CloudLan');
$backend->Set('name', 'Private backend');
$backend->Set('cloud_id', $secondCloud->GetKey());
$backend->Set('org_id', $providerId);
$backend->Set('provider_resource_id', '2');
$backend->Set('public', false);
$backend->DBInsert();
$balancer = MetaModel::NewObject('CloudNetworkLoadBalancer');
$balancer->Set('name', 'Test ingress');
$balancer->Set('org_id', $providerId);
$balancer->Set('cloud_id', $secondCloud->GetKey());
$balancer->Set('provider_resource_id', '390b2184-40ed-46ae-a984-09251ec97a63');
$balancer->Set('listener_lan_id', $lan->GetKey());
$balancer->Set('backend_lan_id', $backend->GetKey());
$balancer->DBInsert();
assertNetworkNeighbours($vpn, false, [$secondCloud]);
$vpnAttachment = MetaModel::NewObject('CloudVpnGatewayLan');
$vpnAttachment->Set('vpn_gateway_id', $vpn->GetKey());
$vpnAttachment->Set('cloud_lan_id', $backend->GetKey());
$vpnAttachment->DBInsert();
assertNetworkNeighbours($secondCloud, true, [$lan, $backend, $gateway, $balancer, $vpn]);
assertNetworkNeighbours($lan, true, [$gateway, $balancer]);
assertNetworkNeighbours($backend, true, [$balancer, $vpn]);
assertNetworkNeighbours($gateway, false, [$secondCloud, $lan]);
assertNetworkNeighbours($balancer, false, [$secondCloud, $lan, $backend]);
assertNetworkNeighbours($vpn, false, [$secondCloud, $backend]);
echo "Cloud and LAN impact graph passed in both directions.\n";

$otherBalancer = MetaModel::NewObject('CloudNetworkLoadBalancer');
$otherBalancer->Set('name', 'Second ingress');
$otherBalancer->Set('provider_resource_id', '0ac26b88-9ca4-46ce-a623-199f73cf28b0');
foreach (['org_id', 'cloud_id', 'listener_lan_id', 'backend_lan_id'] as $field) {
    $otherBalancer->Set($field, $balancer->Get($field));
}
$otherBalancer->DBInsert();

// Deliberately reuse rule UUID, listener and target endpoints across two independent balancers.
$paths = [];
foreach ([$balancer, $otherBalancer] as $owner) {
    $listener = MetaModel::NewObject('CloudNetworkLoadBalancerListenerAddress');
    $listener->Set('load_balancer_id', $owner->GetKey());
    $listener->Set($hostField, $publicHost);
    $listener->DBInsert();
    $forward = MetaModel::NewObject('CloudNetworkLoadBalancerForwardingRule');
    $forward->Set('name', 'Example HTTP forwarding');
    $forward->Set('protocol', 'http');
    $forward->Set('provider_resource_id', 'cfe95df5-6d3e-4e51-8490-2234dc4044dc');
    $forward->Set('load_balancer_id', $owner->GetKey());
    $forward->Set('listener_address_id', $listener->GetKey());
    $forward->Set('listener_port', 80);
    $forward->DBInsert();
    $target = MetaModel::NewObject('CloudNetworkLoadBalancerRuleTarget');
    $target->Set('rule_id', $forward->GetKey());
    $target->Set($hostField, $hasBridge ? $hostIds['192.0.2.11'] : '192.0.2.11');
    $target->Set('port', 8443);
    $target->Set('weight', 0);
    $target->DBInsert();
    $paths[] = [$owner, $forward, $target];
}
foreach ($paths as [$owner, $rule, $membership]) {
    foreach ([[$owner, $rule], [$rule, $membership]] as [$parent, $child]) {
        $down = MetaModel::GetRelatedObjectsDown('impacts', [$parent], 1)->GetObjectsByClass()[get_class($child)] ?? [];
        $up = MetaModel::GetRelatedObjectsUp('impacts', [$child], 1)->GetObjectsByClass()[get_class($parent)] ?? [];
        if (count($down) !== 1 || $down[0]->GetKey() != $child->GetKey()
            || count($up) !== 1 || $up[0]->GetKey() != $parent->GetKey()) {
            throw new RuntimeException('Each impact edge must stay within its owning balancer and forwarding rule.');
        }
    }
}
foreach (['CloudNetworkLoadBalancerForwardingRule' => ['down', 'up'], 'CloudNetworkLoadBalancerRuleTarget' => ['up']] as $class => $directions) {
    $actions = MetaModel::EnumRelationsEx($class)['impacts'] ?? [];
    if (array_diff($directions, array_keys($actions))) {
        throw new RuntimeException("The native relationship menu for $class is missing a forwarding impact direction.");
    }
}
[$balancer, $forward, $target] = $paths[0];
$forward->Reload();
$balancer->Reload();
if ($forward->Get('protocol') !== 'http'
    || (int) $balancer->Get('rules_list')->Fetch()->GetKey() !== (int) $forward->GetKey()
    || (int) $forward->Get('targets_list')->Fetch()->GetKey() !== (int) $target->GetKey()
    || (int) $target->Get('weight') !== 0 || !MetaModel::IsValidAttCode('CloudNetworkLoadBalancerRuleTarget', $hostField)
    || MetaModel::IsValidAttCode('CloudNetworkLoadBalancerRuleTarget', $hasBridge ? 'address' : 'ipaddress_id')) {
    throw new RuntimeException('The forwarding rule must own its zero-weight target in the installed address representation.');
}
$duplicate = MetaModel::NewObject('CloudNetworkLoadBalancerRuleTarget');
$duplicate->Set('rule_id', $forward->GetKey());
$duplicate->Set($hostField, $target->Get($hostField));
$duplicate->Set('port', 8443);
if ($duplicate->CheckToWrite()[0]) {
    throw new RuntimeException('A target endpoint can appear only once on a rule.');
}
$duplicate->Set('port', 8444);
if (!$duplicate->CheckToWrite()[0]) {
    throw new RuntimeException('A different port on the same host is a separate target endpoint.');
}
if (!$hasBridge) {
    $duplicate->Set('address', '2001:0db8::1');
    if ($duplicate->CheckToWrite()[0]) {
        throw new RuntimeException('Bare targets must reject a noncanonical IP address.');
    }
    $duplicate->Set('address', '2001:db8::1');
    if (!$duplicate->CheckToWrite()[0]) {
        throw new RuntimeException('Bare targets must accept the corresponding canonical IP address.');
    }
}
$forward->Set('listener_port', 65536);
$target->Set('weight', 257);
if ($forward->CheckToWrite()[0] || $target->CheckToWrite()[0]) {
    throw new RuntimeException('Listener ports and target weights must stay within their supported ranges.');
}
echo "Load balancer forwarding rule and target identity passed.\n";

// Both managed types reuse the installed address classes and expose distinct rule types.
if (!MetaModel::IsAbstract('CloudManagedLoadBalancer') || MetaModel::IsAbstract('CloudApplicationLoadBalancer')
    || MetaModel::GetAttributeDef('CloudApplicationLoadBalancer', 'rules_list')->GetLinkedClass() !== 'CloudApplicationLoadBalancerForwardingRule'
    || MetaModel::GetAttributeDef('CloudNetworkLoadBalancer', 'rules_list')->GetLinkedClass() !== 'CloudNetworkLoadBalancerForwardingRule'
    || MetaModel::IsValidAttCode('CloudClassicLoadBalancer', 'listener_lan_id')) {
    throw new RuntimeException('Unexpected managed load balancer class hierarchy or rules.');
}
$alb = MetaModel::NewObject('CloudApplicationLoadBalancer');
$alb->Set('name', 'Application ingress');
$alb->Set('provider_resource_id', '319095a4-0362-43ac-a3bb-91c3c0e80102');
foreach (['org_id', 'cloud_id', 'listener_lan_id', 'backend_lan_id'] as $field) {
    $alb->Set($field, $balancer->Get($field));
}
foreach (['listener_lan_id', 'backend_lan_id'] as $field) {
    foreach ([$alb, $balancer] as $owner) {
        $owner->Set($field, $sameNumberLanIds[0]);
        if ($owner->CheckToWrite()[0]) {
            throw new RuntimeException(get_class($owner)." accepted a foreign VDC's $field.");
        }
        $owner->Set($field, $field === 'listener_lan_id' ? $lan->GetKey() : $backend->GetKey());
    }
}
$alb->DBInsert();
$classicBalancer = MetaModel::NewObject('CloudClassicLoadBalancer');
$classicBalancer->Set('name', 'Classic ingress');
$classicBalancer->Set('org_id', $providerId);
$classicBalancer->Set('cloud_id', $secondCloud->GetKey());
$classicBalancer->Set('provider_resource_id', 'ff9e1d82-9e2b-4c96-8f8e-eb5d3c6909e3');
$classicBalancer->DBInsert();
foreach ([$lan, $gateway, $classicBalancer, $balancer, $alb, ...$vpnGateways] as $resource) {
    foreach (['production', 'obsolete', 'production'] as $status) {
        $resource->Set('status', $status);
        $resource->DBUpdate();
        $resource->Reload();
        if ($resource->Get('status') !== $status || $resource->IsObsolete() !== ($status === 'obsolete')) {
            throw new RuntimeException('The native obsolescence flag must follow ' . get_class($resource) . " status $status.");
        }
    }
}
$memberNic = $lanInterfaces[$sameNumberLanIds[1]];
$membership = MetaModel::NewObject('lnkCloudClassicLoadBalancerToLogicalInterface');
$membership->Set('load_balancer_id', $classicBalancer->GetKey());
$membership->Set('logicalinterface_id', $memberNic->GetKey());
$membership->DBInsert();
$memberNic->Reload();
if ($memberNic->Get('classic_load_balancers_list')->GetColumnAsArray('load_balancer_id', false) != [$classicBalancer->GetKey()]) {
    throw new RuntimeException('The NIC must retain its reverse list of classic load balancers.');
}
$secondCloud->Reload();
$expectedResources = [
    $lan->GetKey() => 'CloudLan', $backend->GetKey() => 'CloudLan', $gateway->GetKey() => 'CloudNatGateway',
    $vpn->GetKey() => 'CloudWireGuardGateway', $balancer->GetKey() => 'CloudNetworkLoadBalancer',
    $otherBalancer->GetKey() => 'CloudNetworkLoadBalancer', $alb->GetKey() => 'CloudApplicationLoadBalancer',
    $classicBalancer->GetKey() => 'CloudClassicLoadBalancer',
];
if ($secondCloud->Get('cloud_network_resources_list')->GetColumnAsArray('finalclass') != $expectedResources) {
    throw new RuntimeException('The Cloud must show exactly its LANs, gateways and load balancers with their concrete classes.');
}
assertNetworkNeighbours($alb, false, [$secondCloud, $lan, $backend]);
foreach ([$secondCloud, $lan, $backend] as $parent) {
    $objects = MetaModel::GetRelatedObjectsDown('impacts', [$parent], 1)->GetObjectsByClass()['CloudApplicationLoadBalancer'] ?? [];
    if (count($objects) !== 1 || $objects[0]->GetKey() != $alb->GetKey()) {
        throw new RuntimeException('Cloud and LAN impacts must reach their application load balancer.');
    }
}
foreach (['Listener', 'Backend'] as $role) {
    $class = 'CloudNetworkLoadBalancer'.$role.'Address';
    $tab = strtolower($role).'_addresses_list';
    $assignment = MetaModel::NewObject($class);
    $assignment->Set('load_balancer_id', $alb->GetKey());
    $assignment->Set($hostField, $publicHost);
    $assignment->DBInsert();
    $alb->Reload();
    $stored = $alb->Get($tab)->Fetch();
    if (!$stored || $alb->Get($tab)->Count() !== 1
        || $stored->GetKey() != $assignment->GetKey() || (string) $stored->Get($hostField) !== (string) $publicHost
        || MetaModel::IsValidAttCode($class, $hasBridge ? 'address' : 'ipaddress_id')) {
        throw new RuntimeException("The ALB $tab must expose exactly its own assignment in the installed representation.");
    }
    if ($role === 'Listener') {
        $rule = MetaModel::GetObject('CloudNetworkLoadBalancerForwardingRule', $forward->GetKey());
        $rule->Set('listener_address_id', $assignment->GetKey());
        if ($rule->CheckToWrite()[0]) {
            throw new RuntimeException('A network forwarding rule accepted a listener owned by an application load balancer.');
        }
    }
}
echo "Shared managed load balancer LANs, addresses and impact relations passed.\n";

require_once __DIR__ . '/alb-routing.php';
$ipv6Target = $hasBridge ? ($hostIds['2001:db8:abcd:1200::11'] ?? null) : '2001:db8::27';
verifyApplicationRouting($alb, $sameNumberLanIds[0], $hostField, $publicHost, $ipv6Target);

$service = MetaModel::NewObject('CloudDatabaseService');
$service->Set('name', 'Example reporting service');
$service->Set('org_id', $providerId);
$service->Set('provider_id', $providerId);
$service->Set('provider_resource_id', '6f10483f-2afa-4ff5-8e53-8ac314389143');
$service->Set('engine', 'MariaDB');
$service->Set('dns_name', 'reporting-db.example.org');
$service->DBInsert();
$service->Reload();
if ($service->Get('dns_name') !== 'reporting-db.example.org') {
    throw new RuntimeException('The managed database service must retain its DNS name.');
}

$server = MetaModel::NewObject('DBServer');
foreach ([[$server, true, true], [MetaModel::NewObject('Middleware'), false, true],
    [MetaModel::NewObject('ContainerApplication'), false, false]] as [$software, $allowsService, $allowsVm]) {
    $systemIds = MetaModel::GetAttributeDef(get_class($software), 'system_id')
        ->GetAllowedValuesAsObjectSet(['this' => $software])->GetColumnAsArray('id');
    $systemIds = array_map('intval', $systemIds);
    if (in_array((int) $service->GetKey(), $systemIds, true) !== $allowsService
        || in_array((int) $vm->GetKey(), $systemIds, true) !== $allowsVm
        || in_array((int) $cloud->GetKey(), $systemIds, true)) {
        throw new RuntimeException('Unexpected host choices for ' . get_class($software) . '.');
    }
}
$server->Set('name', 'Example reporting engine');
$server->Set('org_id', $providerId);
$server->Set('system_id', $service->GetKey());
$server->DBInsert();
$schema = MetaModel::NewObject('DatabaseSchema');
$schema->Set('name', 'reporting');
$schema->Set('org_id', $providerId);
$schema->Set('dbserver_id', $server->GetKey());
$schema->DBInsert();

foreach ([[$service, 'softwares_list', $server], [$server, 'dbschema_list', $schema]] as [$host, $tab, $child]) {
    $host->Reload();
    $children = $host->Get($tab);
    if ($children->Count() !== 1 || (int) $children->Fetch()->GetKey() !== (int) $child->GetKey()) {
        throw new RuntimeException("The native $tab relationship must list the assigned " . get_class($child) . '.');
    }
    $down = MetaModel::GetRelatedObjectsDown('impacts', [$host], 1)->GetObjectsByClass()[get_class($child)] ?? [];
    $up = MetaModel::GetRelatedObjectsUp('impacts', [$child], 1)->GetObjectsByClass()[get_class($host)] ?? [];
    if (count($down) !== 1 || $down[0]->GetKey() != $child->GetKey()
        || count($up) !== 1 || $up[0]->GetKey() != $host->GetKey()) {
        throw new RuntimeException("Unexpected impact neighbours for the native $tab relationship.");
    }
}
echo "Managed database host choices, engine, schema and impact relationships passed.\n";

$secondService = MetaModel::NewObject('CloudDatabaseService');
$secondService->Set('name', 'Example backup catalog');
$secondService->Set('org_id', $providerId);
$secondService->Set('provider_id', $providerId);
$secondService->Set('provider_resource_id', 'b9565245-2bcf-47ff-901d-193230f0ee01');
$secondService->Set('engine', 'PostgreSQL');
$secondService->DBInsert();
$lanAttribute = MetaModel::GetAttributeDef('CloudDatabaseService', 'cloud_lan_id');
$addressAttribute = MetaModel::GetAttributeDef('CloudDatabaseService', $hostField);
if (!$lanAttribute->IsNull($secondService->Get('cloud_lan_id'))
    || !$addressAttribute->IsNull($secondService->Get($hostField))) {
    throw new RuntimeException('A service must allow an unknown LAN and host address.');
}

// Both VDCs use the same provider LAN number. Follow the selected CloudLan CI.
[$firstLan, $secondLan] = array_map(
    /**
     * Load one of the LAN fixtures used to verify VDC-scoped database service placement.
     *
     * @param int $id Persistent CloudLan ID from the fixture set.
     * @return \CloudLan The requested LAN.
     * @throws \CoreException If the required LAN cannot be found.
     * @throws \ArchivedObjectException If the LAN is archived and archive mode is disabled.
     */
    static fn (int $id) => MetaModel::GetObject('CloudLan', $id),
    $sameNumberLanIds
);
$service->Set('cloud_lan_id', $firstLan->GetKey());
$service->DBUpdate();
$secondService->Set('cloud_lan_id', $secondLan->GetKey());
$secondService->DBUpdate();
foreach ([[$firstLan, $service], [$secondLan, $secondService]] as [$network, $database]) {
    $network->Reload();
    $members = $network->Get('database_services_list')->GetColumnAsArray('id', false);
    $down = MetaModel::GetRelatedObjectsDown('impacts', [$network], 1)->GetObjectsByClass()['CloudDatabaseService'] ?? [];
    $up = MetaModel::GetRelatedObjectsUp('impacts', [$database], 1)->GetObjectsByClass()['CloudLan'] ?? [];
    if (array_map('intval', $members) !== [(int) $database->GetKey()]
        || count($down) !== 1 || $down[0]->GetKey() != $database->GetKey()
        || count($up) !== 1 || $up[0]->GetKey() != $network->GetKey()) {
        throw new RuntimeException('The LAN tab and impact relations must follow the direct service LAN reference.');
    }
}
$service->Set('cloud_lan_id', $secondLan->GetKey());
$service->DBUpdate();
$firstLan->Reload();
$secondLan->Reload();
if ($firstLan->Get('database_services_list')->Count() !== 0 || $secondLan->Get('database_services_list')->Count() !== 2) {
    throw new RuntimeException('Reassigning the LAN must move the service between the native reverse lists.');
}
echo "Database service LAN reference, reverse list and impact relationships passed.\n";

$hostA = '198.51.100.27';
if ($hasBridge) {
    $addressOwner = MetaModel::NewObject('Organization');
    $addressOwner->Set('name', 'Example IPAM organization');
    $addressOwner->DBInsert();
    $sharedAddress = MetaModel::NewObject('IPv4Address');
    $sharedAddress->Set('org_id', $addressOwner->GetKey());
    $sharedAddress->Set('ip', $hostA);
    $sharedAddress->DBInsert();
    $hostA = $sharedAddress->GetKey();
    $picker = $addressAttribute->GetAllowedValuesAsObjectSet(['this' => $service]);
    if (!in_array((int) $hostA, array_map('intval', $picker->GetColumnAsArray('id')), true)) {
        throw new RuntimeException('An accessible IP address in another IPAM organization must be selectable.');
    }
}
$hostB = $hasBridge ? $hostIds[$secondHost] : $secondHost;
foreach ([[$secondService, $hostA], [$service, $hostA], [$service, $hostB],
    [$service, $addressAttribute->GetNullValue()]] as [$database, $host]) {
    $database->Set($hostField, $host);
    $database->DBUpdate();
    $database->Reload();
    if ((string) $database->Get($hostField) !== (string) $host
        || $database->Get('cloud_lan_id') != $secondLan->GetKey()) {
        throw new RuntimeException('Changing the service host address must preserve its LAN.');
    }
}
$secondService->Reload();
if ((string) $secondService->Get($hostField) !== (string) $hostA
    || ($hasBridge && (MetaModel::GetObject('IPAddress', $hostA, false) === null
        || MetaModel::GetObject('IPAddress', $hostB, false) === null))) {
    throw new RuntimeException('Clearing a service address must preserve independent uses and IPAM hosts.');
}
echo "Database service address changes and independent IP ownership passed.\n";

if ($hasStorage) {
    $endpoint = $hasStorageBridge ? 'ipaddress_id' : 'address';
    if (MetaModel::IsValidAttCode('CloudNAS', $hasStorageBridge ? 'address' : 'ipaddress_id')) {
        throw new RuntimeException('A managed NAS must expose one service address representation.');
    }
    foreach (['details', 'list', 'standard_search'] as $view) {
        $fields = MetaModel::FlattenZList(MetaModel::GetZListItems('CloudNAS', $view));
        if (array_diff(['cloud_id', 'cloud_lan_id', 'capacity_gib', $endpoint], $fields)
            || array_intersect(['rack_id', 'serialnumber', 'managementip', 'managementip_id'], $fields)) {
            throw new RuntimeException("Unexpected network or physical inventory fields in CloudNAS $view.");
        }
    }

    $ordinaryNas = MetaModel::NewObject('NAS');
    $ordinaryNas->Set('name', 'Ordinary NAS');
    $ordinaryNas->Set('org_id', $providerId);
    $ordinaryNas->DBInsert();
    $ordinaryShare = MetaModel::NewObject('NASFileSystem');
    $ordinaryShare->Set('nas_id', $ordinaryNas->GetKey());
    $ordinaryShare->Set('name', 'Ordinary file system');
    $ordinaryShare->DBInsert();
    foreach ([$ordinaryNas, $ordinaryShare] as $object) {
        $object->Reload();
        if ((string) $object->Get('provider_resource_id') !== '') {
            throw new RuntimeException('A manually maintained storage object must work without a provider ID.');
        }
    }

    $clusterIds = ['efd99dfa-80d4-44bd-aaab-d9aa4aa479b0', 'b95e0715-d1c4-48b0-8d85-8fd51678d68b'];
    $shareIds = ['eea1828b-25aa-478a-9c4a-72829f1a2fcc', 'deaeed8e-cb83-4199-ac61-c0d100e726b1'];
    $clusters = [];
    $shares = [];
    foreach ([$cloud, $secondCloud] as $i => $owner) {
        $cluster = MetaModel::NewObject('CloudNAS');
        $cluster->Set('name', "File storage $i");
        $cluster->Set('org_id', $providerId);
        $cluster->Set('provider_resource_id', $clusterIds[$i]);
        $cluster->Set('cloud_id', $owner->GetKey());
        $cluster->Set('cloud_lan_id', $sameNumberLanIds[$i]);
        $cluster->Set('status', 'production');
        $host = $i === 0 ? '192.0.2.10' : $secondHost;
        $value = $hasStorageBridge ? $hostIds[$host] : $host;
        $cluster->Set($endpoint, $value);
        $capacityGiB = $i === 0 ? 2048 : 4096;
        $cluster->Set('capacity_gib', $capacityGiB);
        $cluster->Set('nfs_min_version', '4.1');
        [$valid, $issues] = $cluster->CheckToWrite();
        if (!$valid) {
            throw new RuntimeException('Cannot persist the managed NAS fixture: ' . implode(', ', $issues));
        }
        $cluster->DBInsert();
        $cluster->Reload();
        if ((string) $cluster->Get($endpoint) !== (string) $value || (int) $cluster->Get('capacity_gib') !== $capacityGiB) {
            throw new RuntimeException('Service address and capacity in GiB must survive a cluster reload.');
        }
        $clusters[] = $cluster;
        foreach ([$owner, MetaModel::GetObject('CloudLan', $sameNumberLanIds[$i])] as $parent) {
            $parent->Reload();
            if ($parent->Get('cloud_nas_list')->GetColumnAsArray('provider_resource_id', false) !== [$clusterIds[$i]]) {
                throw new RuntimeException('Cloud and LAN must list exactly their own managed NAS.');
            }
        }

        $share = MetaModel::NewObject('NASFileSystem');
        $share->Set('name', 'orders-archive');
        $share->Set('nas_id', $cluster->GetKey());
        $share->Set('provider_resource_id', $shareIds[$i]);
        $share->Set('export_path', "/exports/$i/orders-archive");
        if ($i === 1) {
            $share->Set('quota_mib', 0);
        }
        $share->DBInsert();
        $share->Reload();
        $quota = $share->Get('quota_mib');
        if (($i === 0 && $quota !== null) || ($i === 1 && (string) $quota !== '0')) {
            throw new RuntimeException('An omitted share quota must remain distinct from an explicitly disabled quota.');
        }
        $cluster->Reload();
        if ($cluster->Get('nasfilesystem_list')->GetColumnAsArray('provider_resource_id', false) !== [$shareIds[$i]]) {
            throw new RuntimeException('The native file system list must show only the shares on this cluster.');
        }
        $shares[] = $share;
    }
    $clusters[0]->Set('cloud_lan_id', $sameNumberLanIds[1]);
    if ($clusters[0]->CheckToWrite()[0]) {
        throw new RuntimeException('A managed NAS must reject a LAN in a different Cloud.');
    }
    $clusters[0]->Set('cloud_lan_id', $sameNumberLanIds[0]);

    $shareKey = $shares[0]->GetKey();
    $shares[0]->Set('name', 'renamed-archive');
    $shares[0]->DBUpdate();
    foreach ($shares as $i => $share) {
        $share->Reload();
        if ($share->Get('provider_resource_id') !== $shareIds[$i] || $share->Get('nas_id') != $clusters[$i]->GetKey()
            || $share->Get('name') !== ($i === 0 ? 'renamed-archive' : 'orders-archive')) {
            throw new RuntimeException('Renaming a share must preserve both identities and their separate owners.');
        }
    }
    if ($shares[0]->GetKey() !== $shareKey) {
        throw new RuntimeException('A managed share must retain its key on rename.');
    }
    foreach (['obsolete', 'production'] as $status) {
        $clusters[0]->Set('status', $status);
        $clusters[0]->DBUpdate();
        foreach ($shares as $i => $share) {
            $share->Reload();
            if ((bool) $share->IsObsolete() !== ($i === 0 && $status === 'obsolete')) {
                throw new RuntimeException('A share must inherit obsolescence only from its own NAS.');
            }
        }
    }
    echo "Managed NAS inventory, addresses, share identity and inherited lifecycle passed.\n";
}

// A VM-wide group and an explicitly assigned NIC group are independent memberships.
$securityGroups = [];
$securityVm = MetaModel::GetObject('VirtualMachine', $memberNic->Get('virtualmachine_id'));
$secondNic = MetaModel::NewObject('LogicalInterface');
$secondNic->Set('name', 'Second security test interface');
$secondNic->Set('virtualmachine_id', $securityVm->GetKey());
$secondNic->DBInsert();
foreach (['1b11943d-511b-4367-a776-a07cf48604a9', '380ca011-343b-4bb3-b4d2-07475f9e1d30'] as $index => $groupUuid) {
    $group = MetaModel::NewObject('CloudSecurityGroup');
    $group->Set('name', $index === 0 ? 'Example VM policy' : 'Example NIC policy');
    $group->Set('cloud_id', $secondCloud->GetKey());
    $group->Set('org_id', $providerId);
    $group->Set('provider_resource_id', $groupUuid);
    $group->DBInsert();
    $securityGroups[$index] = $group;
}
foreach ([['VirtualMachine', 'virtualmachine_id', 'virtualmachines_list', $securityVm],
    ['LogicalInterface', 'logicalinterface_id', 'logicalinterfaces_list', $memberNic]] as $index => [$class, $field, $tab, $member]) {
    $group = $securityGroups[$index];
    $membership = MetaModel::NewObject('lnkCloudSecurityGroupTo' . $class);
    $membership->Set('security_group_id', $group->GetKey());
    $membership->Set($field, $member->GetKey());
    $membership->DBInsert();
    $member->Reload();
    $group->Reload();
    if ($group->Get($tab)->GetColumnAsArray($field, false) != [$member->GetKey()]
        || $member->Get('security_groups_list')->GetColumnAsArray('security_group_id', false) != [$group->GetKey()]) {
        throw new RuntimeException("The $class membership must be visible from both endpoints.");
    }
}
$secondNic->Reload();
if ($secondNic->Get('security_groups_list')->Count() !== 0 || $securityGroups[0]->Get('logicalinterfaces_list')->Count() !== 0) {
    throw new RuntimeException('VM membership must not create direct memberships for its interfaces.');
}
foreach ([['security_group_id', $securityGroups[0], '6f84bca9-dd22-4615-bf60-5f8cede76857'],
    ['logicalinterface_id', $memberNic, '612ee9ba-f47b-46c9-90cd-5ad0df82e74e'],
    ['logicalinterface_id', $secondNic, '23576f76-2c3d-4c12-8fae-e5cb54480b74']] as [$ownerField, $owner, $ruleUuid]) {
    $rule = MetaModel::NewObject('CloudFirewallRule');
    $rule->Set('name', 'Example inbound rule');
    $rule->Set('provider_resource_id', $ruleUuid);
    $rule->Set('protocol', 'tcp');
    $rule->Set('source_ip', '198.51.100.0/24');
    if ($rule->CheckToWrite()[0]) {
        throw new RuntimeException('A firewall rule must have an owner.');
    }
    $rule->Set($ownerField, $owner->GetKey());
    $rule->DBInsert();
    $owner->Reload();
    if ($owner->Get('firewall_rules_list')->GetColumnAsArray('id', false) != [$rule->GetKey()]
        || $rule->Get('source_ip') !== '198.51.100.0/24') {
        throw new RuntimeException('Only the configured owner must expose the rule and its external source prefix.');
    }
    $rule->Set('logicalinterface_id', $memberNic->GetKey());
    $rule->Set('security_group_id', $securityGroups[0]->GetKey());
    if ($rule->CheckToWrite()[0]) {
        throw new RuntimeException('A firewall rule cannot belong to both a NIC and a security group.');
    }
}
echo "Direct security memberships, firewall rule ownership and external prefixes passed.\n";
