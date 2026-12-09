<?php

/**
 * Validate the bundle descriptor, module registration and iTop data model schemas.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use DOMDocument;
use RuntimeException;
use SimpleXMLElement;

require_once __DIR__ . '/../../scripts/release-version.php';

$root = dirname(__DIR__, 2);
$schemas = getenv('ITOP_SCHEMA_DIR') ?: $root . '/.tmp/schemas';
$name = 'br-cloud-datamodel';
$bridge = 'br-cloud-datamodel-bridge-for-teemip';
$version = projectVersion($root);
$schemaFiles = ['extension.xml' => 'extension.xsd'];
foreach (CLOUD_RELEASE_MODULES as $module) {
    $schemaFiles["$module/datamodel.$module.xml"] = '3.3/itop_design.xsd';
}
foreach ($schemaFiles as $file => $schema) {
    $xml = new DOMDocument();
    if (!$xml->load("$root/$file", LIBXML_NONET) || !$xml->schemaValidate("$schemas/$schema")) {
        throw new RuntimeException("Schema validation failed for $file using $schemas/$schema");
    }
}
/** Capture the real setup registration during a native check without loading the iTop runtime. */
final class RegistrationCapture
{
    /** @var array<string,mixed> Module metadata passed to the installer. */
    public static array $metadata = [];

    /**
     * Capture the latest module registration so the native test can inspect its setup metadata.
     *
     * @param string $file Path supplied by the module registration. Accepted for setup API compatibility.
     * @param string $id Module identifier and version. Accepted for setup API compatibility.
     * @param array<string,mixed> $metadata Registration properties saved for the test assertions.
     * @return void
     */
    public static function AddModule(string $file, string $id, array $metadata): void
    {
        self::$metadata = $metadata;
    }
}

class_alias(RegistrationCapture::class, 'SetupWebPage');
require "$root/$name/module.$name.php";
$required = ['itop-virtualization-mgmt/3.3.0', 'itop-container-mgmt/3.3.0'];
$metadata = RegistrationCapture::$metadata;
if ($metadata['dependencies'] !== $required || $metadata['data.struct'] !== []
    || $metadata['data.sample'] !== []) {
    throw new RuntimeException('Unexpected dependencies or sample registration.');
}
require "$root/$bridge/module.$bridge.php";
$bridgeMetadata = RegistrationCapture::$metadata;
if ($bridgeMetadata['dependencies'] !== ["$name/$version", 'teemip-ip-mgmt/3.3.1 || !(teemip-ip-mgmt/0.0.0)',
        'teemip-ipv6-mgmt/3.3.1 || !(teemip-ipv6-mgmt/0.0.0)',
        'teemip-virtualization-mgmt-adaptor/3.2.3 || !(teemip-virtualization-mgmt-adaptor/0.0.0)']
    || $bridgeMetadata['mandatory'] !== false || empty($bridgeMetadata['auto_select'])) {
    throw new RuntimeException('Unexpected optional bridge registration.');
}
foreach ([CLOUD_STORAGE_MODULE => ['br-cloud-datamodel', 'itop-storage-mgmt'],
    CLOUD_STORAGE_TEEMIP_BRIDGE => ['br-cloud-datamodel', 'itop-storage-mgmt', 'teemip-ip-mgmt']] as $module => $prerequisites) {
    require "$root/$module/module.$module.php";
    $registration = RegistrationCapture::$metadata;
    $selection = array_map(
        /**
         * Build the installer predicate for a prerequisite module.
         *
         * @param string $id Module identifier to include in the selection expression.
         * @return string PHP expression used in the expected auto_select setting.
         */
        static fn (string $id): string => 'SetupInfo::ModuleIsSelected("' . $id . '")',
        $prerequisites
    );
    $external = $module === CLOUD_STORAGE_MODULE ? 'itop-storage-mgmt/3.3.0' : 'teemip-ip-mgmt/3.3.1';
    [$externalId] = explode('/', $external);
    $parent = CLOUD_BUNDLED_DEPENDENCIES[$module][0];
    if ($registration['mandatory'] !== false || $registration['auto_select'] !== implode(' && ', $selection)
        || $registration['dependencies'] !== ["$parent/$version", "$external || !($externalId/0.0.0)"]) {
        throw new RuntimeException("Unexpected optional dependencies or setup selection for $module.");
    }
}
$storageModule = CLOUD_STORAGE_MODULE;
$storage = simplexml_load_file("$root/$storageModule/datamodel.$storageModule.xml", SimpleXMLElement::class, LIBXML_NONET);
$nas = $storage->xpath("classes/class[@id='CloudNAS' and parent='NAS']")[0] ?? null;
if ($nas === null) {
    throw new RuntimeException('Managed file storage must extend the native NAS class.');
}
foreach (['reconciliation', "uniqueness_rules/rule[is_blocking='true']"] as $path) {
    if (array_map('strval', $nas->xpath("properties/$path/attributes/attribute/@id")) !== ['cloud_id', 'provider_resource_id']) {
        throw new RuntimeException("Unexpected CloudNAS $path.");
    }
}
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
$badges = $storage->xpath("menus/menu[@id='ConfigManagementOverview']/definition/cells/cell[@id='1']/dashlets/dashlet[class='CloudNAS']");
if (count($badges) !== 1 || (string) $badges[0]->attributes('xsi', true)->type !== 'DashletBadge') {
    throw new RuntimeException('The virtualization dashboard must expose one CloudNAS badge.');
}
$base = simplexml_load_file("$root/$name/datamodel.$name.xml", SimpleXMLElement::class, LIBXML_NONET);
foreach (['CloudPrivateCrossConnect', 'CloudLan', 'CloudNatGateway', 'CloudNetworkLoadBalancer', 'CloudApplicationLoadBalancer', 'CloudIpsecGateway', 'CloudWireGuardGateway', 'CloudBlockVolume', 'CloudBackupUnit', 'CloudDatabaseService'] as $class) {
    $badges = $base->xpath("menus/menu[@id='ConfigManagementOverview']/definition/cells/cell[@id='1']"
        . "/dashlets/dashlet[class='$class']");
    if (count($badges) !== 1 || (string) $badges[0]->attributes('xsi', true)->type !== 'DashletBadge') {
        throw new RuntimeException("Missing or duplicate virtualization badge for $class.");
    }
}
$network = $base->xpath("classes/class[@id='CloudNetworkResource' and parent='FunctionalCI' and properties/abstract='true']")[0] ?? null;
if ($network === null || $network->xpath('properties/uniqueness_rules/rule')) {
    throw new RuntimeException('Each network resource type must define its own identity.');
}
$form = $network->presentation;
foreach (['details', 'search', 'default_search', 'list'] as $view) {
    if (!$form->xpath("$view/items/item")) {
        throw new RuntimeException("Missing shared Cloud network resource view: $view.");
    }
}
foreach (['col:col1' => ['ConfigMgmt:baseinfo', 'Virtualization:moreinfo'],
    'col:col2' => ['ConfigMgmt:dates', 'ConfigMgmt:otherinfo']] as $column => $groups) {
    foreach ($groups as $group) {
        if (!$form->xpath("details/items/item[@id='$column']/items/item[@id='fieldset:$group']/items/item")) {
            throw new RuntimeException("Missing or empty $group fieldset on CloudNetworkResource.");
        }
    }
}
foreach (['contacts_list', 'documents_list', 'applicationsolution_list'] as $tab) {
    if (!$form->xpath("details/items/item[@id='$tab']")) {
        throw new RuntimeException("Missing CloudNetworkResource relationship tab: $tab.");
    }
}
$cloudLan = $base->xpath("classes/class[@id='CloudLan']")[0];
$volume = $base->xpath("classes/class[@id='CloudBlockVolume' and parent='FunctionalCI']")[0];
$service = $base->xpath("classes/class[@id='CloudDatabaseService' and parent='FunctionalCI']")[0];
$dns = $service->xpath("fields/field[@id='dns_name']")[0] ?? null;
if ($dns === null || (string) $dns->attributes('xsi', true)->type !== 'AttributeString'
    || (string) $dns->is_null_allowed !== 'true'
    || !$service->xpath("presentation/details//item[@id='col:col2']//item[@id='dns_name']")
    || !$service->xpath("presentation/search//item[@id='dns_name']")
    || !$service->xpath("presentation/list//item[@id='dns_name']")) {
    throw new RuntimeException('The managed database service must expose its optional DNS name.');
}
foreach (['backup_location' => 'AttributeString', 'backup_retention_days' => 'AttributeInteger', 'snapshot_hours_utc' => 'AttributeString'] as $field => $type) {
    $definition = $service->xpath("fields/field[@id='$field' and is_null_allowed='true' and not(default_value)]")[0] ?? null;
    if ($definition === null || (string) $definition->attributes('xsi', true)->type !== $type
        || !$service->xpath("presentation/details//item[@id='fieldset:Cloud:Backup']/items/item[@id='$field']")
        || !$service->xpath("presentation/search/items/item[@id='$field']")) {
        throw new RuntimeException("Unexpected managed database backup field: $field.");
    }
}
$crossConnect = $base->xpath("classes/class[@id='CloudPrivateCrossConnect' and parent='FunctionalCI']")[0];
if (!$crossConnect->xpath("fields/field[@id='lans_list' and linked_class='CloudLan' and ext_key_to_me='cross_connect_id']")
    || !$cloudLan->xpath("fields/field[@id='cross_connect_id' and target_class='CloudPrivateCrossConnect' and is_null_allowed='true']")
    || !$cloudLan->xpath("presentation/list//item[@id='cloud_id']")
    || !$crossConnect->xpath("presentation/details//item[@id='lans_list']")) {
    throw new RuntimeException('Each private cross connect must list its LANs with their respective Clouds.');
}
$backupUnit = $base->xpath("classes/class[@id='CloudBackupUnit' and parent='FunctionalCI']")[0];
$email = $backupUnit->xpath("fields/field[@id='email' and is_null_allowed='true']")[0] ?? null;
if ($email === null || (string) $email->attributes('xsi', true)->type !== 'AttributeEmailAddress'
    || !$backupUnit->xpath("fields/field[@id='volumes_list' and linked_class='CloudBlockVolume' and ext_key_to_me='backup_unit_id']")
    || !$volume->xpath("fields/field[@id='backup_unit_id' and target_class='CloudBackupUnit' and is_null_allowed='true']")
    || !$backupUnit->xpath("presentation/details//item[@id='volumes_list']")
    || !$volume->xpath("presentation/details//item[@id='backup_unit_id']")) {
    throw new RuntimeException('Each backup unit must expose its optional registered email and volumes assigned at provisioning.');
}
foreach ([$network, $volume, $service, $crossConnect, $backupUnit] as $managedCi) {
    $status = $managedCi->xpath("fields/field[@id='status']")[0] ?? null;
    if ($status === null || (string) $status->attributes('xsi', true)->type !== 'AttributeEnum'
        || (string) $status->default_value !== 'implementation' || (string) $status->is_null_allowed !== 'false'
        || array_map('strval', $status->xpath('values/value/code')) !== ['implementation', 'production', 'obsolete']
        || (string) $managedCi->properties->obsolescence->condition !== "status = 'obsolete'") {
        throw new RuntimeException("Unexpected native lifecycle for {$managedCi['id']}.");
    }
    $views = (string) $managedCi['id'] === 'CloudNetworkResource' ? ['details', 'search', 'default_search'] : ['details', 'search', 'default_search', 'list'];
    foreach ($views as $view) {
        if (!$managedCi->xpath("presentation/$view//item[@id='status']")) {
            throw new RuntimeException("Missing {$managedCi['id']} status in $view.");
        }
    }
}
foreach (['CloudBackupUnit' => ['provider_resource_id'], 'CloudPrivateCrossConnect' => ['provider_resource_id'], 'CloudBlockVolume' => ['cloud_id', 'provider_resource_id'],
    'lnkCloudBlockVolumeToVirtualMachine' => ['volume_id', 'virtualmachine_id']] as $class => $keys) {
    $properties = $base->xpath("classes/class[@id='$class']/properties")[0];
    foreach (['reconciliation', "uniqueness_rules/rule[is_blocking='true']"] as $path) {
        if (array_map('strval', $properties->xpath("$path/attributes/attribute/@id")) !== $keys) {
            throw new RuntimeException("Unexpected $path for $class.");
        }
    }
}

$vm = $base->xpath("classes/class[@id='VirtualMachine']")[0];
$hostname = $vm->xpath("fields/field[@id='hostname' and sql='hostname' and is_null_allowed='true']")[0] ?? null;
if ($hostname === null || (string) $hostname->attributes('xsi', true)->type !== 'AttributeString'
    || !$vm->xpath("presentation/details//item[@id='fieldset:Server:baseinfo']//item[@id='hostname']")
    || !$vm->xpath("presentation/search/items/item[@id='hostname']")) {
    throw new RuntimeException('VMs must expose an optional, searchable hostname in their general information.');
}
$resourceId = $vm->xpath("fields/field[@id='provider_resource_id' and sql='provider_resource_id' and is_null_allowed='true']")[0] ?? null;
if ($resourceId === null || (string) $resourceId->attributes('xsi', true)->type !== 'AttributeString'
    || !$vm->xpath("presentation/details//item[@id='fieldset:Cloud:Provider']//item[@id='provider_resource_id']")) {
    throw new RuntimeException('VMs must expose an optional provider resource ID in the neutral provider section.');
}
$gateway = $base->xpath("classes/class[@id='CloudNatGateway' and parent='CloudNetworkResource']")[0] ?? null;
$cloud = $base->xpath("classes/class[@id='Cloud']")[0];
$resources = $cloud->xpath("fields/field[@id='cloud_network_resources_list']")[0] ?? null;
if ($gateway === null || $resources === null
    || (string) $resources->attributes('xsi', true)->type !== 'AttributeLinkedSet'
    || (string) $resources->linked_class !== 'CloudNetworkResource' || (string) $resources->ext_key_to_me !== 'cloud_id'
    || (string) $resources->edit_mode !== 'none'
    || !$cloud->xpath("presentation/details/items/item[@id='cloud_network_resources_list']")
    || array_map('strval', $network->xpath('presentation/list/items/item/@id')) !== ['finalclass']) {
    throw new RuntimeException('The read-only Cloud resource tab must show the linked name and concrete resource class.');
}
$parent = $network->xpath("fields/field[@id='cloud_id' and target_class='Cloud' and is_null_allowed='false']")[0] ?? null;
$id = $network->xpath("fields/field[@id='provider_resource_id' and is_null_allowed='false']")[0] ?? null;
if ($parent === null || (string) $parent->attributes('xsi', true)->type !== 'AttributeExternalKey'
    || $id === null || (string) $id->attributes('xsi', true)->type !== 'AttributeString'
    || !$network->xpath("fields/field[@id='cloud_name' and extkey_attcode='cloud_id' and target_attcode='name']")) {
    throw new RuntimeException('Network resources require a Cloud reference, its displayed name and a provider resource ID.');
}
foreach (['reconciliation', "uniqueness_rules/rule[@id='gateway_id_in_cloud' and is_blocking='true']"] as $path) {
    $codes = array_map('strval', $gateway->xpath("properties/$path/attributes/attribute/@id"));
    if ($codes !== ['cloud_id', 'provider_resource_id']) {
        throw new RuntimeException('NAT gateway identity must be scoped to its Cloud.');
    }
}

$vpn = $base->xpath("classes/class[@id='CloudVpnGateway' and properties/abstract='true']")[0];
$rule = $vpn->xpath("properties/uniqueness_rules/rule[@id='gateway_id_in_cloud' and is_blocking='true']/attributes/attribute/@id");
if (array_map('strval', $rule) !== ['cloud_id', 'provider_resource_id'] || $vpn->xpath("fields/field[@id='protocol' or @id='source_namespace']")) {
    throw new RuntimeException('The two VPN types must share one Cloud-local provider ID rule.');
}
foreach (['CloudVpnGateway', 'CloudIpsecGateway', 'CloudWireGuardGateway'] as $vpnClass) {
    $class = $base->xpath("classes/class[@id='$vpnClass']")[0];
    if (array_map('strval', $class->xpath('properties/reconciliation/attributes/attribute/@id')) !== ['cloud_id', 'provider_resource_id']) {
        throw new RuntimeException("Unexpected reconciliation key for $vpnClass.");
    }
}
foreach (['CloudIpsecGateway' => ['ike_version'], 'CloudWireGuardGateway' => ['listen_port', 'interface_addresses_list']] as $vpnClass => $fields) {
    $class = $base->xpath("classes/class[@id='$vpnClass' and parent='CloudVpnGateway' and properties/abstract='false']")[0];
    if (array_map('strval', $class->xpath('fields/field/@id')) !== $fields) {
        throw new RuntimeException("Unexpected protocol-specific fields on $vpnClass.");
    }
}
$interfaceParent = $base->xpath("classes/class[@id='CloudVpnGatewayInterfaceAddress']/fields/field[@id='vpn_gateway_id']/target_class")[0];
if ((string) $interfaceParent !== 'CloudWireGuardGateway') {
    throw new RuntimeException('Only WireGuard gateways can have interface addresses.');
}

$model = simplexml_load_file("$root/$bridge/datamodel.$bridge.xml", SimpleXMLElement::class, LIBXML_NONET);
$networkGroup = "presentation/details/items/item[@id='col:col2']/items/item[@id='fieldset:Cloud:Network']/items";
foreach (['cloud_lan_id', 'address', 'dns_name'] as $field) {
    if (!$service->xpath("$networkGroup/item[@id='$field']")
        || !$service->xpath("fields/field[@id='$field' and is_null_allowed='true']")) {
        throw new RuntimeException("Expected optional $field in the database service's Network fieldset.");
    }
}
$serviceBridge = $model->xpath("classes/class[@id='CloudDatabaseService']")[0];
if (!$serviceBridge->xpath("fields/field[@id='ipaddress_id' and target_class='IPAddress' and is_null_allowed='true']")
    || !$serviceBridge->xpath("fields/field[@id='address' and @_delta='delete']")
    || !$serviceBridge->xpath("$networkGroup/item[@id='address' and @_delta='delete']")
    || !$serviceBridge->xpath("$networkGroup/item[@id='ipaddress_id' and @_delta='define']")
    || !$service->xpath("fields/field[@id='cloud_lan_id' and target_class='CloudLan']")
    || !$cloudLan->xpath("fields/field[@id='database_services_list' and linked_class='CloudDatabaseService' and ext_key_to_me='cloud_lan_id']")
    || !$cloudLan->xpath("relations/relation[@id='impacts']//neighbour[attribute='database_services_list']")) {
    throw new RuntimeException('Unexpected managed database service LAN or TeemIP mapping.');
}
$nic = $base->xpath("classes/class[@id='LogicalInterface']")[0];
if (!$nic->xpath("fields/field[@id='provider_resource_id' and is_null_allowed='true']")
    || !$nic->xpath("fields/field[@id='cloud_lan_id' and target_class='CloudLan' and is_null_allowed='true']")
    || !$cloudLan->xpath("fields/field[@id='logical_interfaces_list' and linked_class='LogicalInterface' and ext_key_to_me='cloud_lan_id']")
    || !$cloudLan->xpath("presentation/details/items/item[@id='logical_interfaces_list']")) {
    throw new RuntimeException('Unexpected Cloud NIC placement.');
}
foreach ([$base, $model] as $variant) {
    $form = $variant->xpath("classes/class[@id='LogicalInterface']/presentation/details")[0];
    $group = $variant === $base ? 'ConfigMgmt:otherinfo' : 'Class:IPInterface:l2info';
    $lan = $form->xpath("items/item[@id='col:col2']/items/item[@id='fieldset:$group']/items/item[@id='cloud_lan_id']");
    if (count($lan) !== 1 || count($form->xpath(".//item[@id='cloud_lan_id']")) !== 1) {
        throw new RuntimeException('Cloud LAN must appear once in the right column of the NIC details.');
    }
    if (!$form->xpath(".//item[@id='provider_resource_id']")) {
        throw new RuntimeException('Missing provider resource ID on the interface.');
    }
    if ($variant->xpath("classes/class[@id='CloudInterfaceAddress' or @id='lnkIPInterfaceToIPAddress']")
        || $variant->xpath("classes/class[@id='LogicalInterface']/fields/field[@id='cloud_addresses_list']")) {
        throw new RuntimeException('Interface addresses must use the native model of the installed profile.');
    }
}
foreach (['CloudVpnGateway', 'CloudIpsecGateway', 'CloudWireGuardGateway'] as $class) {
    $group = $model->xpath("classes/class[@id='$class']/presentation/details/items/item[@id='col:col1']"
        . "/items/item[@id='fieldset:Virtualization:moreinfo']/items")[0] ?? null;
    if ($group === null || !$group->xpath("item[@id='public_endpoint' and @_delta='delete']")
        || !$group->xpath("item[@id='public_endpoint_id' and @_delta='define']")) {
        throw new RuntimeException("The bridge must replace the endpoint in the $class details fieldset.");
    }
}
$list = $model->xpath("classes/class[@id='Cloud']/fields/field[@id='ip_objects_list']")[0] ?? null;
$link = $model->xpath("classes/class[@id='lnkCloudToIPObject']")[0] ?? null;
if ($list === null || $link === null || (string) $list->attributes('xsi', true)->type !== 'AttributeLinkedSetIndirect'
    || (string) $list->linked_class !== 'lnkCloudToIPObject' || (string) $list->ext_key_to_me !== 'cloud_id'
    || (string) $list->ext_key_to_remote !== 'ipobject_id') {
    throw new RuntimeException('Unexpected Cloud IP object list.');
}
foreach (['cloud_id' => 'Cloud', 'ipobject_id' => 'IPObject'] as $code => $target) {
    $key = $link->xpath("fields/field[@id='$code']")[0] ?? null;
    if ($key === null || (string) $key->attributes('xsi', true)->type !== 'AttributeExternalKey'
        || (string) $key->target_class !== $target || (string) $key->is_null_allowed !== 'false') {
        throw new RuntimeException("Unexpected Cloud IP object link endpoint: $code");
    }
}
if ($link->xpath("fields/field[@id='source_key']")) {
    throw new RuntimeException('Cloud IP object links must leave import ownership to synchronization replicas.');
}
$filter = 'SELECT IPObject WHERE id IN (SELECT IPBlock) OR id IN (SELECT IPSubnet)';
$remote = $link->xpath("fields/field[@id='ipobject_id']")[0];
foreach ([$list, $remote] as $selector) {
    if (preg_replace('/\s+/', ' ', trim((string) $selector->filter)) !== $filter) {
        throw new RuntimeException('Both IP object selectors must restrict choices to blocks and subnets.');
    }
}
$rules = $link->xpath("properties/uniqueness_rules/rule[is_blocking='true']/attributes");
$pairRule = false;
foreach ($rules as $attributes) {
    $codes = array_map('strval', $attributes->xpath('attribute/@id'));
    sort($codes);
    if ($codes === ['cloud_id', 'ipobject_id']) {
        $pairRule = true;
    }
}
if (!$pairRule) {
    throw new RuntimeException('The Cloud and IP object must form a unique pair.');
}
$ruleClass = $base->xpath("classes/class[@id='CloudNatGatewayRule']")[0];
foreach (['destination_port_start', 'destination_port_end'] as $code) {
    $field = $ruleClass->xpath("fields/field[@id='$code']")[0];
    if ((string) $field->attributes('xsi', true)->type !== 'AttributeInteger'
        || (string) $field->is_null_allowed !== 'true' || isset($field->default_value)) {
        throw new RuntimeException("NAT port bound $code must be a nullable integer without a default.");
    }
}
$ruleForm = $ruleClass->presentation->details;
foreach ([
    ['col:col1', 'ConfigMgmt:baseinfo', ['name', 'org_id', 'nat_gateway_id']],
    ['col:col1', 'Cloud:Provider', ['provider_resource_id']],
    ['col:col2', 'CloudNatGatewayRule:TrafficMatch', ['protocol', 'source_cidr', 'destination_cidr', 'destination_port_start', 'destination_port_end']],
    ['col:col2', 'CloudNatGatewayRule:Translation', ['rule_type', 'public_address_id']],
] as [$column, $group, $fields]) {
    $items = $ruleForm->xpath("items/item[@id='$column']/items/item[@id='fieldset:$group']/items/item/@id");
    if (array_diff($fields, array_map('strval', $items))) {
        throw new RuntimeException("Missing NAT rule fields in $column / $group.");
    }
}
$attachment = 'CloudNatGatewayLan';
$assignment = 'CloudNatGatewayLanAddress';
$publicAddress = 'CloudNatGatewayPublicAddress';
foreach ([
    [$gateway, 'lan_attachments_list', $attachment, 'nat_gateway_id'],
    [$gateway, 'public_addresses_list', $publicAddress, 'nat_gateway_id'],
    [$gateway, 'rules_list', 'CloudNatGatewayRule', 'nat_gateway_id'],
    [$base->xpath("classes/class[@id='$attachment']")[0] ?? null, 'addresses_list', $assignment, 'attachment_id'],
] as [$owner, $field, $child, $foreignKey]) {
    $set = $owner?->xpath("fields/field[@id='$field']")[0] ?? null;
    if ($set === null || (string) $set->attributes('xsi', true)->type !== 'AttributeLinkedSet'
        || (string) $set->linked_class !== $child || (string) $set->ext_key_to_me !== $foreignKey
        || !$owner->xpath("presentation/details//item[@id='$field']")) {
        throw new RuntimeException("Missing navigable gateway child list: $field.");
    }
}

foreach ([$attachment => ['nat_gateway_id' => 'CloudNatGateway', 'cloud_lan_id' => 'CloudLan'],
    $assignment => ['attachment_id' => $attachment, 'address' => 'AttributeString'],
    $publicAddress => ['nat_gateway_id' => 'CloudNatGateway', 'address' => 'AttributeString']] as $class => $identity) {
    $node = $base->xpath("classes/class[@id='$class']")[0];
    foreach ($identity as $code => $target) {
        $field = $node->xpath("fields/field[@id='$code' and is_null_allowed='false']")[0] ?? null;
        $type = $code === 'address' ? 'AttributeString' : 'AttributeExternalKey';
        if ($field === null || (string) $field->attributes('xsi', true)->type !== $type
            || ($type === 'AttributeExternalKey' && ((string) $field->target_class !== $target
                || (string) $field->on_target_delete !== 'DEL_MANUAL'))) {
            throw new RuntimeException("Unexpected field in gateway inventory identity: $class.$code.");
        }
    }
    foreach (['reconciliation', "uniqueness_rules/rule[is_blocking='true']"] as $path) {
        $codes = array_map('strval', $node->xpath("properties/$path/attributes/attribute/@id"));
        if ($codes !== array_keys($identity)) {
            throw new RuntimeException("Unexpected identity in $class $path.");
        }
    }
}
foreach ([$assignment, $publicAddress] as $class) {
    $addressField = "classes/class[@id='$class']/fields/field[@id='ipaddress_id']";
    $ipam = $model->xpath($addressField)[0] ?? null;
    $node = $model->xpath("classes/class[@id='$class']")[0];
    if (!$node->xpath("fields/field[@id='address' and @_delta='delete']")
        || !$node->xpath("properties/naming/attributes/attribute[@id='ipaddress_id_friendlyname' and @_delta='define']")
        || !$node->xpath("properties/reconciliation/attributes/attribute[@id='ipaddress_id' and @_delta='define']")
        || !$node->xpath("properties/uniqueness_rules/rule/attributes/attribute[@id='ipaddress_id' and @_delta='define']")
        || $node->xpath("presentation/list//item[@id='ipaddress_id']")
        || $base->xpath("classes/class[@id='$class']/presentation/list//item[@id='address']")
        || $base->xpath($addressField) || $ipam === null || (string) $ipam->target_class !== 'IPAddress'
        || (string) $ipam->attributes('xsi', true)->type !== 'AttributeExternalKey'
        || (string) $ipam->is_null_allowed !== 'false'
        || (string) $ipam->filter !== 'SELECT IPAddress WHERE org_id = :this->org_id'
        || !$model->xpath("classes/class[@id='$class']/presentation/details//item[@id='ipaddress_id']")) {
        throw new RuntimeException('The bridge must replace the NAT address throughout the model with its required IPAM reference.');
    }
}
$nlbClass = 'CloudNetworkLoadBalancer';
$managed = $base->xpath("classes/class[@id='CloudManagedLoadBalancer' and parent='CloudNetworkResource' and properties/abstract='true']")[0] ?? null;
$nlb = $base->xpath("classes/class[@id='$nlbClass']")[0];
if ($managed === null || $managed->xpath("fields/field[@id='rules_list']")) {
    throw new RuntimeException('The managed balancer parent must share only the network configuration.');
}
foreach ([$nlbClass, 'CloudApplicationLoadBalancer'] as $class) {
    $subclass = $base->xpath("classes/class[@id='$class' and parent='CloudManagedLoadBalancer']")[0] ?? null;
    if ($subclass === null) {
        throw new RuntimeException("$class must inherit from the managed load balancer.");
    }
    foreach (['reconciliation', 'uniqueness_rules/rule[is_blocking="true"]'] as $path) {
        if (array_map('strval', $subclass->xpath("properties/$path/attributes/attribute/@id")) !== ['cloud_id', 'provider_resource_id']) {
            throw new RuntimeException("The $class ID must be scoped to its Cloud.");
        }
    }
}
foreach (['listener', 'backend'] as $role) {
    $class = $nlbClass . ucfirst($role) . 'Address';
    $lan = $managed->xpath("fields/field[@id='{$role}_lan_id' and target_class='CloudLan' and is_null_allowed='false']")[0] ?? null;
    $list = $managed->xpath("fields/field[@id='{$role}_addresses_list']")[0] ?? null;
    if ((string) $lan?->filter !== 'SELECT CloudLan WHERE cloud_id = :this->cloud_id'
        || (string) $list?->linked_class !== $class || (string) $list?->ext_key_to_me !== 'load_balancer_id'
        || !$managed->xpath("presentation/details/items/item[@id='{$role}_addresses_list']")) {
        throw new RuntimeException("Invalid load balancer LAN or address list for $role.");
    }
    $assignment = $base->xpath("classes/class[@id='$class']")[0];
    if (!$assignment->xpath("fields/field[@id='load_balancer_id' and target_class='CloudManagedLoadBalancer']")) {
        throw new RuntimeException("$class must accept either concrete managed balancer.");
    }
    $ipam = $model->xpath("classes/class[@id='$class']")[0];
    foreach (['reconciliation', 'uniqueness_rules/rule'] as $path) {
        if (array_map('strval', $assignment->xpath("properties/$path/attributes/attribute/@id")) !== ['load_balancer_id', 'address']
            || !$ipam->xpath("properties/$path/attributes/attribute[@id='ipaddress_id' and @_delta='define']")) {
            throw new RuntimeException("Invalid address identity for $class.");
        }
    }
    if (!$ipam->xpath("fields/field[@id='address' and @_delta='delete']")
        || !$ipam->xpath("fields/field[@id='ipaddress_id' and target_class='IPAddress' and on_target_delete='DEL_MANUAL']")) {
        throw new RuntimeException("The TeemIP bridge must replace the host literal for $class.");
    }
}
$forward = $base->xpath("classes/class[@id='CloudNetworkLoadBalancerForwardingRule']")[0];
if (!$forward->xpath("fields/field[@id='load_balancer_id' and target_class='CloudNetworkLoadBalancer']")) {
    throw new RuntimeException('Existing forwarding rules must accept only a network load balancer as owner.');
}
$protocol = $forward->xpath("fields/field[@id='protocol']")[0];
if (array_map('strval', $protocol->xpath('values/value/code')) !== ['tcp', 'http'] || (string) $protocol->default_value !== 'tcp') {
    throw new RuntimeException('Forwarding rules must support TCP and HTTP with TCP as the default.');
}
$target = $base->xpath("classes/class[@id='CloudNetworkLoadBalancerRuleTarget']")[0];
$targetBridge = $model->xpath("classes/class[@id='CloudNetworkLoadBalancerRuleTarget']")[0];
foreach ([[$forward, ['load_balancer_id', 'provider_resource_id']], [$target, ['rule_id', 'address', 'port']]] as [$node, $expectedKeys]) {
    foreach (['reconciliation', "uniqueness_rules/rule[is_blocking='true']"] as $path) {
        if (array_map('strval', $node->xpath("properties/$path/attributes/attribute/@id")) !== $expectedKeys) {
            throw new RuntimeException("Unexpected forwarding identity on {$node['id']}.");
        }
    }
}
foreach ([[$nlb, 'rules_list', 'CloudNetworkLoadBalancerForwardingRule', 'load_balancer_id'],
    [$forward, 'targets_list', 'CloudNetworkLoadBalancerRuleTarget', 'rule_id']] as [$owner, $code, $child, $key]) {
    if (!$owner->xpath("fields/field[@id='$code' and linked_class='$child' and ext_key_to_me='$key']")
        || !$owner->xpath("relations/relation[@id='impacts']/neighbours/neighbour[attribute='$code']")
        || !$owner->xpath("presentation/details//item[@id='$code']")) {
        throw new RuntimeException("Expected $code on {$owner['id']}.");
    }
}
if (!$target->xpath("fields/field[@id='rule_id' and on_target_delete='DEL_AUTO']")
    || !$targetBridge->xpath("fields/field[@id='ipaddress_id' and target_class='IPAddress' and on_target_delete='DEL_MANUAL']")
    || !$targetBridge->xpath("fields/field[@id='address' and @_delta='delete']")) {
    throw new RuntimeException('Removing a rule must remove its memberships and preserve target address objects.');
}
$albForwardClass = 'CloudApplicationLoadBalancerForwardingRule';
$httpRuleClass = 'CloudApplicationLoadBalancerHttpRule';
$groupClass = 'CloudLoadBalancerTargetGroup';
foreach ([$albForwardClass => ['load_balancer_id', 'provider_resource_id'],
    $httpRuleClass => ['forwarding_rule_id', 'name'], $groupClass => ['org_id', 'provider_resource_id']] as $class => $key) {
    $node = $base->xpath("classes/class[@id='$class']")[0] ?? null;
    foreach (['reconciliation', "uniqueness_rules/rule[is_blocking='true']"] as $path) {
        if ($node === null || array_map('strval', $node->xpath("properties/$path/attributes/attribute/@id")) !== $key) {
            throw new RuntimeException("Unexpected application routing identity on $class.");
        }
    }
}
foreach (['CloudApplicationLoadBalancer' => ['rules_list', $albForwardClass, 'load_balancer_id'],
    $albForwardClass => ['http_rules_list', $httpRuleClass, 'forwarding_rule_id'],
    $groupClass => ['used_by_list', $httpRuleClass, 'target_group_id']] as $owner => [$tab, $child, $key]) {
    $node = $base->xpath("classes/class[@id='$owner']")[0];
    if (!$node->xpath("fields/field[@id='$tab' and linked_class='$child' and ext_key_to_me='$key']")
        || !$node->xpath("presentation/details//item[@id='$tab']")) {
        throw new RuntimeException("Missing $owner relationship tab $tab.");
    }
}
$memberClass = 'CloudLoadBalancerTargetGroupMember';
$group = $base->xpath("classes/class[@id='$groupClass']")[0];
$member = $base->xpath("classes/class[@id='$memberClass']")[0] ?? null;
$memberBridge = $model->xpath("classes/class[@id='$memberClass']")[0] ?? null;
$maintenance = $member?->xpath("fields/field[@id='maintenance_enabled']")[0] ?? null;
if ($maintenance === null || (string) $maintenance->attributes('xsi', true)->type !== 'AttributeEnum'
    || (string) $maintenance->is_null_allowed !== 'true' || (string) $maintenance->default_value !== ''
    || array_diff(['enabled', 'disabled'], array_map('strval', $maintenance->xpath('values/value/code')))
    || count($maintenance->xpath('values/value')) !== 2) {
    throw new RuntimeException('An unreported maintenance setting must remain distinct from enabled and disabled.');
}
if (!$group->xpath("fields/field[@id='targets_list' and linked_class='$memberClass' and ext_key_to_me='target_group_id']")
    || !$group->xpath("presentation/details//item[@id='targets_list']")
    || !$member?->xpath("fields/field[@id='target_group_id' and target_class='$groupClass' and on_target_delete='DEL_AUTO']")
    || !$memberBridge?->xpath("fields/field[@id='address' and @_delta='delete']")
    || !$memberBridge->xpath("fields/field[@id='ipaddress_id' and target_class='IPAddress' and on_target_delete='DEL_MANUAL']")) {
    throw new RuntimeException('Each target group must own its target memberships and preserve the referenced IPAM addresses.');
}
$httpRule = $base->xpath("classes/class[@id='$httpRuleClass']")[0];
if (array_map('strval', $httpRule->xpath("fields/field[@id='action']/values/value/code")) !== ['forward', 'redirect', 'static']
    || (string) $httpRule->xpath("fields/field[@id='conditions']")[0]->attributes('xsi', true)->type !== 'AttributeText') {
    throw new RuntimeException('Each HTTP rule must retain the action and its ordered condition text.');
}
$classic = $base->xpath("classes/class[@id='CloudClassicLoadBalancer' and parent='CloudNetworkResource']")[0];
$linkClass = 'lnkCloudClassicLoadBalancerToLogicalInterface';
$pair = $base->xpath("classes/class[@id='$linkClass']")[0];
foreach (['reconciliation', "uniqueness_rules/rule[is_blocking='true']"] as $path) {
    if (array_map('strval', $pair->xpath("properties/$path/attributes/attribute/@id")) !== ['load_balancer_id', 'logicalinterface_id']
        || array_map('strval', $classic->xpath("properties/$path/attributes/attribute/@id")) !== ['cloud_id', 'provider_resource_id']) {
        throw new RuntimeException('Each balancer and its NIC memberships must retain their own synchronization identity.');
    }
}
foreach (['CloudClassicLoadBalancer' => ['logicalinterfaces_list', 'load_balancer_id', 'logicalinterface_id'],
    'LogicalInterface' => ['classic_load_balancers_list', 'logicalinterface_id', 'load_balancer_id']] as $class => [$tab, $owner, $remote]) {
    $relation = $base->xpath("classes/class[@id='$class']/fields/field[@id='$tab' and linked_class='$linkClass'"
        . " and ext_key_to_me='$owner' and ext_key_to_remote='$remote']");
    if (!$relation || !$base->xpath("classes/class[@id='$class']/presentation/details//item[@id='$tab']")) {
        throw new RuntimeException("Missing classic load balancer membership on $class.");
    }
}
if (!$base->xpath("classes/class[@id='LogicalInterface']/relations/relation[@id='impacts']//neighbour[attribute='classic_load_balancers_list']")
    || !$base->xpath("menus//dashlet[class='CloudClassicLoadBalancer']")
    || !$model->xpath("classes/class[@id='CloudClassicLoadBalancer']/fields/field[@id='ip_address' and @_delta='delete']")
    || !$model->xpath("classes/class[@id='CloudClassicLoadBalancer']/fields/field[@id='ip_address_id' and target_class='IPAddress']")) {
    throw new RuntimeException('Unexpected classic load balancer lifecycle, dependency graph, navigation or address replacement.');
}
foreach ([$base, $model] as $module) {
    if ($module->xpath("//*[@id='prefix_length']")) {
        throw new RuntimeException('Cloud host addresses must leave network prefixes to IPAM subnets.');
    }
}
foreach (['VirtualMachine' => ['virtualmachine_id', 'virtualmachines_list'],
    'LogicalInterface' => ['logicalinterface_id', 'logicalinterfaces_list']] as $endpoint => [$field, $tab]) {
    $link = 'lnkCloudSecurityGroupTo' . $endpoint;
    foreach (['CloudSecurityGroup' => [$tab, 'security_group_id', $field],
        $endpoint => ['security_groups_list', $field, 'security_group_id']] as $class => [$attribute, $local, $remote]) {
        if (!$base->xpath("classes/class[@id='$class']/fields/field[@id='$attribute' and linked_class='$link'"
            . " and ext_key_to_me='$local' and ext_key_to_remote='$remote']")
            || !$base->xpath("classes/class[@id='$class']/presentation/details//item[@id='$attribute']")) {
            throw new RuntimeException("Missing direct security group membership on $class.");
        }
    }
}
foreach (['CloudSecurityGroup' => 'security_group_id', 'LogicalInterface' => 'logicalinterface_id'] as $owner => $field) {
    if (!$base->xpath("classes/class[@id='$owner']/fields/field[@id='firewall_rules_list'"
        . " and linked_class='CloudFirewallRule' and ext_key_to_me='$field']")
        || !$base->xpath("classes/class[@id='CloudFirewallRule']/fields/field[@id='$field' and target_class='$owner'"
            . " and is_null_allowed='true']")
        || !$base->xpath("classes/class[@id='$owner']/relations/relation[@id='impacts']//neighbour[attribute='firewall_rules_list']")) {
        throw new RuntimeException("The firewall rule must be reachable through the $owner that owns it.");
    }
}

echo "Cloud module registration, network inventory, IP object links and XML schemas passed.\n";
