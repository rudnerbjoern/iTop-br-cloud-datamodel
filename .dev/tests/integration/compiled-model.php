<?php

/**
 * Check the installed model contracts and effective UI fields for the active module profile.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use AttributeExternalKey;
use AttributeIPAddress;
use AttributeLinkedSetIndirect;
use AttributeString;
use MetaModel;
use RuntimeException;

/**
 * Check compiled classes, relationship types, nullable keys and form layouts.
 * @param array<string, mixed> $aInstalled
 * @throws \RuntimeException If a required fixture or installed model assertion fails.
 */
function VerifyCompiledModel(
    array $aInstalled,
    bool $bHasBridge,
    bool $bHasIpv6,
    bool $bHasStorage,
    bool $bHasStorageBridge
): void {
    $classes = [
        'CloudCertificateProvider' => 'FunctionalCI', 'CloudCertificateAutomation' => 'FunctionalCI',
        'CloudCertificate' => 'FunctionalCI', 'CloudObjectStorageBucket' => 'FunctionalCI', 'CloudGpu' => 'FunctionalCI',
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
        ['CloudGpu', 'virtualmachine_id', 'VirtualMachine', false],
        ['CloudObjectStorageBucket', 'provider_id', 'Organization', false],
        ['CloudCertificateProvider', 'provider_id', 'Organization', false],
        ['CloudCertificateAutomation', 'certificate_provider_id', 'CloudCertificateProvider', false],
        ['CloudCertificate', 'automation_id', 'CloudCertificateAutomation', true],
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
    if (
        $bHasStorage !== isset($aInstalled['itop-storage-mgmt']) || $bHasStorageBridge !== ($bHasStorage && $bHasBridge)
        || MetaModel::IsValidClass('CloudNAS') !== $bHasStorage
    ) {
        throw new RuntimeException('Managed file storage modules must follow the installed Storage Management and IPAM choices.');
    }
    if ($bHasStorage) {
        $classes['CloudNAS'] = 'NAS';
        $references[] = ['CloudNAS', 'cloud_id', 'Cloud', false];
        $references[] = ['CloudNAS', 'cloud_lan_id', 'CloudLan', false];
        $references[] = ['NASFileSystem', 'nas_id', 'NAS', false];
        if ($bHasStorageBridge) {
            $references[] = ['CloudNAS', 'ipaddress_id', 'IPAddress', true];
        }
    }
    if (isset($aInstalled['teemip-ip-mgmt'])) {
        $classes += ['IPv4Address' => 'IPAddress', 'IPv4Subnet' => 'IPSubnet'];
        $references[] = ['IPv4Address', 'subnet_id', 'IPv4Subnet', true];
    }
    if ($bHasIpv6) {
        $classes += ['IPv6Address' => 'IPAddress', 'IPv6Subnet' => 'IPSubnet'];
        $references[] = ['IPv6Address', 'subnet_id', 'IPv6Subnet', true];
    }
    if ($bHasBridge) {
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
    if (isset($aInstalled['teemip-virtualization-mgmt-adaptor'])) {
        $references[] = ['VirtualMachine', 'managementip_id', 'IPAddress', true];
    }
    foreach ($classes as $class => $parent) {
        if (!MetaModel::IsValidClass($class) || !is_subclass_of($class, $parent)) {
            throw new RuntimeException("Expected $class to inherit from $parent.");
        }
    }
    foreach ($references as [$class, $field, $target, $nullable]) {
        $attribute = MetaModel::GetAttributeDef($class, $field);
        if (
            !($attribute instanceof AttributeExternalKey)
            || $attribute->GetTargetClass() !== $target || $attribute->IsNullAllowed() !== $nullable
        ) {
            throw new RuntimeException("Unexpected compiled relation: $class.$field");
        }
    }
    foreach (
        [
        'CloudDatabaseService' => ['provider_id', 'provider_resource_id', 'engine', 'dns_name', 'location_id', 'softwares_list', 'cloud_lan_id', $bHasBridge ? 'ipaddress_id' : 'address',
            'backup_location', 'backup_retention_days', 'snapshot_hours_utc',
            'business_criticity', 'move2production', 'description', 'groups_list', 'contacts_list', 'documents_list', 'applicationsolution_list'],
        'CloudCertificateProvider' => ['provider_id', 'provider_resource_id', 'automations_list'],
        'CloudCertificateAutomation' => ['certificate_provider_id', 'key_algorithm', 'certificates_list'],
        'CloudCertificate' => ['automation_id', 'common_name', 'subject_alternative_names', 'serial_number', 'valid_from', 'valid_until'],
        'Cloud' => ['cloud_block_volumes_list'],
        'CloudBlockVolume' => ['cloud_id', 'provider_resource_id', 'capacity_gb', 'storage_class', 'backup_unit_id', 'virtualmachines_list'],
        'CloudObjectStorageBucket' => ['name', 'provider_id', 'owner_type', 'owner_identifier', 'region', 'status',
            'business_criticity', 'move2production', 'description', 'groups_list', 'contacts_list', 'documents_list', 'applicationsolution_list'],
        'CloudBackupUnit' => ['email', 'volumes_list', 'provider_resource_id', 'status', 'business_criticity', 'move2production',
            'description', 'groups_list', 'contacts_list', 'documents_list', 'applicationsolution_list'],
        'VirtualMachine' => ['logicalinterface_list', 'cloud_block_volumes_list', 'cloud_gpus_list'],
        'CloudGpu' => ['virtualmachine_id', 'provider_resource_id', 'vendor', 'model', 'attachment_mode', 'status'],
        'LogicalInterface' => ['cloud_lan_id', 'provider_resource_id'],
        'CloudLan' => ['logical_interfaces_list', 'database_services_list', 'cross_connect_id'],
        'CloudPrivateCrossConnect' => ['provider_resource_id', 'status', 'lans_list', 'business_criticity', 'move2production',
            'description', 'groups_list', 'contacts_list', 'documents_list', 'applicationsolution_list'],
        ] as $class => $fields
    ) {
        $form = MetaModel::FlattenZList(MetaModel::GetZListItems($class, 'details'));
        if (array_diff($fields, $form)) {
            throw new RuntimeException("The $class details must expose its Cloud inventory fields and relationships.");
        }
    }
    $classicAddress = $bHasBridge ? 'ip_address_id' : 'ip_address';
    if (MetaModel::IsValidAttCode('CloudClassicLoadBalancer', $bHasBridge ? 'ip_address' : 'ip_address_id')) {
        throw new RuntimeException('Only the address representation for the installed profile may exist.');
    }
    foreach (
        ['LogicalInterface' => ['classic_load_balancers_list'], 'Cloud' => ['cloud_network_resources_list'],
        'CloudClassicLoadBalancer' => ['logicalinterfaces_list', 'status', 'dhcp', $classicAddress]] as $class => $fields
    ) {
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
    if (isset($aInstalled['teemip-config-mgmt-adaptor'])) {
        $addresses = MetaModel::GetAttributeDef('LogicalInterface', 'ip_list');
        if (
            !$addresses instanceof AttributeLinkedSetIndirect || $addresses->GetLinkedClass() !== 'lnkIPInterfaceToIPAddress'
            || $addresses->GetExtKeyToMe() !== 'ipinterface_id' || $addresses->GetExtKeyToRemote() !== 'ipaddress_id'
            || MetaModel::GetAttributeOrigin('LogicalInterface', 'ip_list') !== 'IPInterface'
        ) {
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
    $endpoint = $bHasBridge ? 'public_endpoint_id' : 'public_endpoint';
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
            if (
                !($state instanceof \AttributeEnum) || $state->IsNullAllowed()
                || $states !== ['implementation', 'obsolete', 'production']
                || MetaModel::NewObject($class)->Get('status') !== 'implementation'
            ) {
                throw new RuntimeException("Unexpected required status enum or default for $class.");
            }
        }
        $form = MetaModel::GetZListItems($class, 'details');
        $baseInfo = $form['col:col1']['fieldset:ConfigMgmt:baseinfo'] ?? [];
        $moreInfo = $form['col:col1']['fieldset:Virtualization:moreinfo'] ?? [];
        $dates = $form['col:col2']['fieldset:ConfigMgmt:dates'] ?? [];
        $otherInfo = $form['col:col2']['fieldset:ConfigMgmt:otherinfo'] ?? [];
        if (
            array_diff(['name', 'org_id', 'status', 'business_criticity'], $baseInfo)
            || array_diff(['cloud_id', 'provider_resource_id', ...$specifics], $moreInfo)
            || !in_array('move2production', $dates, true) || array_diff(['description', 'groups_list'], $otherInfo)
            || array_diff(['contacts_list', 'documents_list', 'applicationsolution_list'], array_filter($form, 'is_string'))
        ) {
            throw new RuntimeException("Unexpected compiled details layout for $class.");
        }
        $search = MetaModel::GetZListItems($class, 'standard_search');
        $defaultSearch = MetaModel::GetZListItems($class, 'default_search');
        $list = MetaModel::GetZListItems($class, 'list');
        $common = ['org_id', 'business_criticity', 'move2production', 'cloud_id', 'provider_resource_id', 'status'];
        if (
            array_diff(['name', ...$common], $search) || array_diff(['friendlyname', 'org_id', 'cloud_id', 'status'], $defaultSearch)
            || array_diff(['org_id', 'cloud_id', 'status'], $list)
        ) {
            throw new RuntimeException("Incomplete compiled search or list layout for $class.");
        }
        if (in_array($endpoint, $specifics, true)) {
            $otherEndpoint = $bHasBridge ? 'public_endpoint' : 'public_endpoint_id';
            if (
                !in_array($endpoint, $list, true) || in_array($endpoint, $search, true)
                || in_array($otherEndpoint, $list, true) || in_array($otherEndpoint, MetaModel::FlattenZList($form), true)
            ) {
                throw new RuntimeException("The $class views must use the endpoint for the installed modules.");
            }
        }
        if (
            array_diff($specifics, [$endpoint], $search)
            || array_diff($specifics, ['ike_version', 'listen_port'], $list)
        ) {
            throw new RuntimeException("Missing class-specific search criteria or columns for $class.");
        }
    }
    $vmId = MetaModel::GetAttributeDef('VirtualMachine', 'provider_resource_id');
    $vmFields = MetaModel::FlattenZList(MetaModel::GetZListItems('VirtualMachine', 'details'));
    if (
        !($vmId instanceof AttributeString) || !$vmId->IsNullAllowed() || !in_array('provider_resource_id', $vmFields, true)
        || (string) MetaModel::NewObject('VirtualMachine')->Get('provider_resource_id') !== ''
    ) {
        throw new RuntimeException('A reserved VM must expose an empty, optional provider resource ID.');
    }
    foreach (['CloudNatGatewayLanAddress', 'CloudNatGatewayPublicAddress', 'CloudDatabaseService'] as $class) {
        if (
            MetaModel::IsValidAttCode($class, 'ipaddress_id') !== $bHasBridge
            || MetaModel::IsValidAttCode($class, 'address') === $bHasBridge
        ) {
            throw new RuntimeException("$class must expose exactly one host address field for this installation.");
        }
    }
    echo "Compiled core and installed extension contracts passed.\n";
}
