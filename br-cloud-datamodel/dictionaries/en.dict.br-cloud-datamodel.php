<?php

/**
 * English labels for provider-neutral Cloud inventory.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

Dict::Add('EN US', 'English', 'English', [
    // Cloud infrastructure dashboard.
    'Menu:CloudInfrastructure' => 'Cloud infrastructure',
    'Menu:CloudInfrastructure:Network' => 'Network',
    'Menu:CloudInfrastructure:VpnSecurity' => 'VPN and security',
    'Menu:CloudInfrastructure:LoadBalancing' => 'Load balancing',
    'Menu:CloudInfrastructure:Storage' => 'Storage and backup',
    'Menu:CloudInfrastructure:Databases' => 'Databases',

    // Cloud and network inventory.
    'Cloud:Backup' => 'Backup',
    'Cloud:Network' => 'Network',
    'Cloud:Provider' => 'Cloud provider',
    'Class:Cloud/Attribute:cloud_block_volumes_list' => 'Block volumes',
    'Class:Cloud/Attribute:cloud_network_resources_list' => 'Network resources',
    'Class:Cloud/Attribute:cloud_network_resources_list+' => 'Includes LANs, gateways and load balancers.',
    'Class:Cloud/Attribute:provider_resource_id' => 'Provider resource ID',
    'Class:Cloud/Attribute:provider_resource_id+' => 'Datacenter ID assigned by the provider.',

    'Class:CloudLan' => 'Cloud LAN',
    'Class:CloudLan+' => 'Local network within one virtual datacenter.',
    'Class:CloudLan/Attribute:cross_connect_id' => 'Private cross connect',
    'Class:CloudLan/Attribute:database_services_list' => 'Database services',
    'Class:CloudLan/Attribute:logical_interfaces_list' => 'Logical interfaces',
    'Class:CloudLan/Attribute:provider_resource_id+' => 'LAN ID within its virtual datacenter.',
    'Class:CloudLan/Attribute:public' => 'Public',

    'Class:CloudLan/UniquenessRule:lan_id_in_cloud' => 'This LAN ID is already used in this virtual datacenter.',
    'Class:CloudLan/UniquenessRule:lan_id_in_cloud+' => 'A LAN ID must be unique within a virtual datacenter.',
    'Class:CloudLan/Check:LoadBalancerInCloud' => 'This LAN must stay in the same datacenter as the load balancer that uses it.',

    'Class:CloudNetworkResource' => 'Cloud network resource',
    'Class:CloudNetworkResource+' => 'Network resource in a virtual datacenter.',
    'Class:CloudNetworkResource/Attribute:cloud_id' => 'Virtual datacenter',
    'Class:CloudNetworkResource/Attribute:cloud_name' => 'Virtual datacenter name',
    'Class:CloudNetworkResource/Attribute:provider_resource_id' => 'Provider resource ID',
    'Class:CloudNetworkResource/Attribute:status' => 'Status',
    'Class:CloudNetworkResource/Attribute:status/Value:implementation' => 'Implementation',
    'Class:CloudNetworkResource/Attribute:status/Value:obsolete' => 'Obsolete',
    'Class:CloudNetworkResource/Attribute:status/Value:production' => 'Production',

    'Class:CloudPrivateCrossConnect' => 'Private cross connect',
    'Class:CloudPrivateCrossConnect+' => 'Private connection between cloud LANs.',
    'Class:CloudPrivateCrossConnect/Attribute:lans_list' => 'Connected LANs',
    'Class:CloudPrivateCrossConnect/Attribute:provider_resource_id' => 'Provider resource ID',
    'Class:CloudPrivateCrossConnect/Attribute:status' => 'Status',
    'Class:CloudPrivateCrossConnect/Attribute:status/Value:implementation' => 'Implementation',
    'Class:CloudPrivateCrossConnect/Attribute:status/Value:obsolete' => 'Obsolete',
    'Class:CloudPrivateCrossConnect/Attribute:status/Value:production' => 'Production',

    'Class:CloudPrivateCrossConnect/UniquenessRule:unique_provider_resource_id' => 'This provider resource ID is already assigned to a private cross connect.',

    // Virtual machines and interfaces.
    'Class:LogicalInterface/Attribute:classic_load_balancers_list' => 'Classic load balancers',
    'Class:LogicalInterface/Attribute:cloud_lan_id' => 'Cloud LAN',
    'Class:LogicalInterface/Attribute:cloud_lan_name' => 'Cloud LAN name',
    'Class:LogicalInterface/Attribute:firewall_rules_list' => 'Firewall rules',
    'Class:LogicalInterface/Attribute:provider_resource_id' => 'Provider resource ID',
    'Class:LogicalInterface/Attribute:security_groups_list' => 'Security groups',

    'Class:VirtualMachine/Attribute:cloud_block_volumes_list' => 'Block volumes',
    'Class:VirtualMachine/Attribute:hostname' => 'Hostname',
    'Class:VirtualMachine/Attribute:hostname+' => 'May differ from the VM name.',
    'Class:VirtualMachine/Attribute:provider_resource_id' => 'Provider resource ID',
    'Class:VirtualMachine/Attribute:provider_resource_id+' => 'VM ID assigned by the provider.',
    'Class:VirtualMachine/Attribute:security_groups_list' => 'Security groups',

    // Backup units and block volumes.
    'Class:CloudBackupUnit' => 'Cloud backup unit',
    'Class:CloudBackupUnit+' => 'Backup unit registered for an organization.',
    'Class:CloudBackupUnit/Attribute:email' => 'Registered email address',
    'Class:CloudBackupUnit/Attribute:provider_resource_id' => 'Provider resource ID',
    'Class:CloudBackupUnit/Attribute:status' => 'Status',
    'Class:CloudBackupUnit/Attribute:status/Value:implementation' => 'Implementation',
    'Class:CloudBackupUnit/Attribute:status/Value:obsolete' => 'Obsolete',
    'Class:CloudBackupUnit/Attribute:status/Value:production' => 'Production',
    'Class:CloudBackupUnit/Attribute:volumes_list' => 'Volumes assigned at provisioning',

    'Class:CloudBackupUnit/UniquenessRule:unique_provider_resource_id' => 'This provider resource ID is already assigned to a backup unit.',

    'Class:CloudBlockVolume' => 'Cloud block volume',
    'Class:CloudBlockVolume+' => 'Block storage volume in a virtual datacenter.',
    'Class:CloudBlockVolume/Attribute:backup_unit_id' => 'Backup unit',
    'Class:CloudBlockVolume/Attribute:backup_unit_id+' => 'Backup unit selected when the volume was created.',
    'Class:CloudBlockVolume/Attribute:capacity_gb' => 'Capacity (GB)',
    'Class:CloudBlockVolume/Attribute:cloud_id' => 'Virtual datacenter',
    'Class:CloudBlockVolume/Attribute:cloud_name' => 'Virtual datacenter name',
    'Class:CloudBlockVolume/Attribute:provider_resource_id' => 'Provider resource ID',
    'Class:CloudBlockVolume/Attribute:status' => 'Status',
    'Class:CloudBlockVolume/Attribute:status/Value:implementation' => 'Implementation',
    'Class:CloudBlockVolume/Attribute:status/Value:obsolete' => 'Obsolete',
    'Class:CloudBlockVolume/Attribute:status/Value:production' => 'Production',
    'Class:CloudBlockVolume/Attribute:storage_class' => 'Storage class',
    'Class:CloudBlockVolume/Attribute:virtualmachines_list' => 'Attached virtual machines',

    'Class:CloudBlockVolume/UniquenessRule:volume_id_in_cloud' => 'This provider volume ID is already used in this virtual datacenter.',

    'Class:lnkCloudBlockVolumeToVirtualMachine' => 'Block volume attachment',
    'Class:lnkCloudBlockVolumeToVirtualMachine/Attribute:virtualmachine_id' => 'Virtual machine',
    'Class:lnkCloudBlockVolumeToVirtualMachine/Attribute:virtualmachine_name' => 'Virtual machine name',
    'Class:lnkCloudBlockVolumeToVirtualMachine/Attribute:volume_id' => 'Block volume',
    'Class:lnkCloudBlockVolumeToVirtualMachine/Attribute:volume_name' => 'Block volume name',

    'Class:lnkCloudBlockVolumeToVirtualMachine/UniquenessRule:no_duplicate' => 'This block volume is already attached to this virtual machine.',

    // Managed databases.
    'Class:CloudDatabaseService' => 'Cloud database service',
    'Class:CloudDatabaseService+' => 'Managed database cluster or replica set.',
    'Class:CloudDatabaseService/Attribute:address' => 'IP address',
    'Class:CloudDatabaseService/Attribute:address+' => 'IPv4 or IPv6 address for client connections.',
    'Class:CloudDatabaseService/Attribute:backup_location' => 'Backup location',
    'Class:CloudDatabaseService/Attribute:backup_retention_days' => 'Retention period (days)',
    'Class:CloudDatabaseService/Attribute:cloud_lan_id' => 'Cloud LAN',
    'Class:CloudDatabaseService/Attribute:dns_name' => 'DNS name',
    'Class:CloudDatabaseService/Attribute:dns_name+' => 'DNS name for client connections.',
    'Class:CloudDatabaseService/Attribute:engine' => 'Database engine',
    'Class:CloudDatabaseService/Attribute:location_id' => 'Service location',
    'Class:CloudDatabaseService/Attribute:provider_id' => 'Cloud provider',
    'Class:CloudDatabaseService/Attribute:provider_resource_id' => 'Provider resource ID',
    'Class:CloudDatabaseService/Attribute:snapshot_hours_utc' => 'Snapshot hours (UTC)',
    'Class:CloudDatabaseService/Attribute:status' => 'Status',
    'Class:CloudDatabaseService/Attribute:status/Value:implementation' => 'Implementation',
    'Class:CloudDatabaseService/Attribute:status/Value:obsolete' => 'Obsolete',
    'Class:CloudDatabaseService/Attribute:status/Value:production' => 'Production',

    // NAT gateways.
    'Class:CloudNatGateway' => 'Cloud NAT gateway',
    'Class:CloudNatGateway+' => 'Translates IP addresses in a virtual datacenter.',
    'Class:CloudNatGateway/Attribute:lan_attachments_list' => 'LAN attachments',
    'Class:CloudNatGateway/Attribute:provider_resource_id+' => 'Gateway ID within its virtual datacenter.',
    'Class:CloudNatGateway/Attribute:public_addresses_list' => 'Public IP addresses',
    'Class:CloudNatGateway/Attribute:rules_list' => 'NAT rules',

    'Class:CloudNatGateway/UniquenessRule:gateway_id_in_cloud' => 'This NAT gateway ID is already used in this virtual datacenter.',
    'Class:CloudNatGateway/UniquenessRule:gateway_id_in_cloud+' => 'A NAT gateway ID must be unique within its virtual datacenter.',

    'Class:CloudNatGatewayLan' => 'NAT gateway LAN attachment',
    'Class:CloudNatGatewayLan+' => 'Connects a NAT gateway to a LAN in the same virtual datacenter.',
    'Class:CloudNatGatewayLan/Attribute:addresses_list' => 'Gateway addresses',
    'Class:CloudNatGatewayLan/Attribute:cloud_lan_id' => 'Cloud LAN',
    'Class:CloudNatGatewayLan/Attribute:nat_gateway_id' => 'NAT gateway',
    'Class:CloudNatGatewayLan/Attribute:org_id' => 'Organization',

    'Class:CloudNatGatewayLan/UniquenessRule:gateway_lan_pair' => 'This gateway is already attached to this LAN.',

    'Class:CloudNatGatewayLanAddress' => 'NAT gateway LAN address',
    'Class:CloudNatGatewayLanAddress+' => 'Private IP address of the gateway on this LAN.',
    'Class:CloudNatGatewayLanAddress/Attribute:address' => 'IP address',
    'Class:CloudNatGatewayLanAddress/Attribute:attachment_id' => 'LAN attachment',
    'Class:CloudNatGatewayLanAddress/Attribute:org_id' => 'Organization',

    'Class:CloudNatGatewayLanAddress/UniquenessRule:host_on_attachment' => 'This host address is already assigned to this LAN attachment.',

    'Class:CloudNatGatewayPublicAddress' => 'Public NAT gateway address',
    'Class:CloudNatGatewayPublicAddress+' => 'Public IP address used by the NAT gateway.',
    'Class:CloudNatGatewayPublicAddress/Attribute:address' => 'IP address',
    'Class:CloudNatGatewayPublicAddress/Attribute:nat_gateway_id' => 'NAT gateway',
    'Class:CloudNatGatewayPublicAddress/Attribute:org_id' => 'Organization',

    'Class:CloudNatGatewayPublicAddress/UniquenessRule:host_on_gateway' => 'This public address is already assigned to this gateway.',
    'Class:CloudNatGatewayPublicAddress/Check:GatewayInUse' => 'A rule on this gateway uses this address.',

    'Class:CloudNatGatewayRule' => 'NAT gateway rule',
    'Class:CloudNatGatewayRule+' => 'Translates the source address of matching traffic.',
    'CloudNatGatewayRule:TrafficMatch' => 'Traffic matching',
    'CloudNatGatewayRule:Translation' => 'Source address translation',
    'Class:CloudNatGatewayRule/Attribute:destination_cidr' => 'Destination network (CIDR)',
    'Class:CloudNatGatewayRule/Attribute:destination_port_end' => 'Last destination port',
    'Class:CloudNatGatewayRule/Attribute:destination_port_start' => 'First destination port',
    'Class:CloudNatGatewayRule/Attribute:name' => 'Name',
    'Class:CloudNatGatewayRule/Attribute:nat_gateway_id' => 'NAT gateway',
    'Class:CloudNatGatewayRule/Attribute:org_id' => 'Organization',
    'Class:CloudNatGatewayRule/Attribute:protocol' => 'Protocol',
    'Class:CloudNatGatewayRule/Attribute:protocol/Value:all' => 'All',
    'Class:CloudNatGatewayRule/Attribute:protocol/Value:icmp' => 'ICMP',
    'Class:CloudNatGatewayRule/Attribute:protocol/Value:tcp' => 'TCP',
    'Class:CloudNatGatewayRule/Attribute:protocol/Value:udp' => 'UDP',
    'Class:CloudNatGatewayRule/Attribute:provider_resource_id' => 'Provider resource ID',
    'Class:CloudNatGatewayRule/Attribute:public_address_id' => 'Translated source address',
    'Class:CloudNatGatewayRule/Attribute:rule_type' => 'Rule type',
    'Class:CloudNatGatewayRule/Attribute:rule_type/Value:snat' => 'SNAT',
    'Class:CloudNatGatewayRule/Attribute:source_cidr' => 'Source network (CIDR)',

    'Class:CloudNatGatewayRule/UniquenessRule:rule_id_on_gateway' => 'This gateway already has a rule with this provider resource ID.',
    'Class:CloudNatGatewayRule/Check:IcmpPorts' => 'An ICMP rule cannot specify destination ports.',
    'Class:CloudNatGatewayRule/Check:InvalidCidr' => '%1$s requires an IP address with a valid CIDR prefix.',
    'Class:CloudNatGatewayRule/Check:InvalidPorts' => 'Use destination ports from 0 to 65535 in ascending order.',
    'Class:CloudNatGatewayRule/Check:PublicAddressOnGateway' => 'Select a public address assigned to this gateway.',

    // Load balancers, listeners and targets.
    'Class:CloudApplicationLoadBalancer' => 'Cloud application load balancer',
    'Class:CloudApplicationLoadBalancer/Attribute:rules_list' => 'Forwarding rules',

    'Class:CloudApplicationLoadBalancer/UniquenessRule:load_balancer_id_in_cloud' => 'This load balancer ID is already used in this virtual datacenter.',

    'Class:CloudApplicationLoadBalancerForwardingRule' => 'ALB forwarding rule',
    'CloudApplicationLoadBalancerForwardingRule:Listener' => 'Listener',
    'Class:CloudApplicationLoadBalancerForwardingRule/Attribute:http_rules_list' => 'HTTP rules',
    'Class:CloudApplicationLoadBalancerForwardingRule/Attribute:listener_address_id' => 'Listener address',
    'Class:CloudApplicationLoadBalancerForwardingRule/Attribute:listener_port' => 'Listener port',
    'Class:CloudApplicationLoadBalancerForwardingRule/Attribute:load_balancer_id' => 'Application load balancer',
    'Class:CloudApplicationLoadBalancerForwardingRule/Attribute:name' => 'Name',
    'Class:CloudApplicationLoadBalancerForwardingRule/Attribute:org_id' => 'Organization',
    'Class:CloudApplicationLoadBalancerForwardingRule/Attribute:protocol' => 'Protocol',
    'Class:CloudApplicationLoadBalancerForwardingRule/Attribute:protocol/Value:http' => 'HTTP',
    'Class:CloudApplicationLoadBalancerForwardingRule/Attribute:protocol/Value:https' => 'HTTPS',
    'Class:CloudApplicationLoadBalancerForwardingRule/Attribute:provider_resource_id' => 'Provider resource ID',

    'Class:CloudApplicationLoadBalancerForwardingRule/UniquenessRule:rule_on_balancer' => 'This load balancer already has a rule with this provider resource ID.',
    'Class:CloudApplicationLoadBalancerForwardingRule/Check:InvalidPort' => 'The listener port must be between 1 and 65535.',
    'Class:CloudApplicationLoadBalancerForwardingRule/Check:ListenerOnBalancer' => 'Choose a listener address assigned to this load balancer.',

    'Class:CloudApplicationLoadBalancerHttpRule' => 'HTTP rule',
    'CloudApplicationLoadBalancerHttpRule:Action' => 'Action',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:action' => 'Action',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:action/Value:forward' => 'Forward',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:action/Value:redirect' => 'Redirect',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:action/Value:static' => 'Static response',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:conditions' => 'Match conditions',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:forwarding_rule_id' => 'Forwarding rule',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:name' => 'Name',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:org_id' => 'Organization',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:position' => 'Evaluation order',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:redirect_location' => 'Redirect destination',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:status_code' => 'HTTP status code',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:target_group_id' => 'Target group',

    'Class:CloudApplicationLoadBalancerHttpRule/UniquenessRule:name_on_forwarding_rule' => 'This name is already in use under this forwarding rule.',
    'Class:CloudApplicationLoadBalancerHttpRule/Check:InvalidAction' => 'Forward requires a target group. Redirect requires a destination and code 301, 302, 303, 307 or 308. A static response requires a code from 200 to 599. Leave other action fields empty.',
    'Class:CloudApplicationLoadBalancerHttpRule/Check:InvalidPosition' => 'Enter an evaluation order of 1 or higher.',

    'Class:CloudClassicLoadBalancer' => 'Classic load balancer',
    'Class:CloudClassicLoadBalancer/Attribute:dhcp' => 'IP via DHCP',
    'Class:CloudClassicLoadBalancer/Attribute:ip_address' => 'IP address',
    'Class:CloudClassicLoadBalancer/Attribute:logicalinterfaces_list' => 'Network interfaces',

    'Class:CloudClassicLoadBalancer/UniquenessRule:classic_balancer_id_in_cloud' => 'A classic load balancer in this virtual datacenter already uses this ID.',

    'Class:CloudLoadBalancerTargetGroup' => 'Load balancer target group',
    'Class:CloudLoadBalancerTargetGroup/Attribute:algorithm' => 'Distribution algorithm',
    'Class:CloudLoadBalancerTargetGroup/Attribute:algorithm/Value:least_connection' => 'Least connections',
    'Class:CloudLoadBalancerTargetGroup/Attribute:algorithm/Value:random' => 'Random',
    'Class:CloudLoadBalancerTargetGroup/Attribute:algorithm/Value:round_robin' => 'Round robin',
    'Class:CloudLoadBalancerTargetGroup/Attribute:algorithm/Value:source_ip' => 'Source IP',
    'Class:CloudLoadBalancerTargetGroup/Attribute:protocol' => 'Backend protocol',
    'Class:CloudLoadBalancerTargetGroup/Attribute:protocol_version' => 'Backend protocol version',
    'Class:CloudLoadBalancerTargetGroup/Attribute:provider_resource_id' => 'Provider resource ID',
    'Class:CloudLoadBalancerTargetGroup/Attribute:status' => 'Status',
    'Class:CloudLoadBalancerTargetGroup/Attribute:status/Value:implementation' => 'Implementation',
    'Class:CloudLoadBalancerTargetGroup/Attribute:status/Value:obsolete' => 'Obsolete',
    'Class:CloudLoadBalancerTargetGroup/Attribute:status/Value:production' => 'Production',
    'Class:CloudLoadBalancerTargetGroup/Attribute:targets_list' => 'Targets',
    'Class:CloudLoadBalancerTargetGroup/Attribute:used_by_list' => 'Used by',

    'Class:CloudLoadBalancerTargetGroup/UniquenessRule:target_group_in_org' => 'This provider resource ID is already in use by a target group in this organization.',

    'Class:CloudLoadBalancerTargetGroupMember' => 'Target group member',
    'CloudLoadBalancerTargetGroupMember:Endpoint' => 'Endpoint',
    'Class:CloudLoadBalancerTargetGroupMember/Attribute:address' => 'Target address',
    'Class:CloudLoadBalancerTargetGroupMember/Attribute:maintenance_enabled' => 'Maintenance mode',
    'Class:CloudLoadBalancerTargetGroupMember/Attribute:maintenance_enabled/Value:disabled' => 'Disabled',
    'Class:CloudLoadBalancerTargetGroupMember/Attribute:maintenance_enabled/Value:enabled' => 'Enabled',
    'Class:CloudLoadBalancerTargetGroupMember/Attribute:org_id' => 'Organization',
    'Class:CloudLoadBalancerTargetGroupMember/Attribute:port' => 'Target port',
    'Class:CloudLoadBalancerTargetGroupMember/Attribute:target_group_id' => 'Target group',
    'Class:CloudLoadBalancerTargetGroupMember/Attribute:weight' => 'Weight',

    'Class:CloudLoadBalancerTargetGroupMember/UniquenessRule:endpoint_in_group' => 'This group already contains this target address and port.',
    'Class:CloudLoadBalancerTargetGroupMember/Check:InvalidAddress' => 'Enter a canonical IPv4 or IPv6 host address.',
    'Class:CloudLoadBalancerTargetGroupMember/Check:InvalidEndpoint' => 'Use a port from 1 to 65535 and a weight from 0 to 256.',

    'Class:CloudManagedLoadBalancer' => 'Managed cloud load balancer',
    'Class:CloudManagedLoadBalancer/Attribute:backend_addresses_list' => 'Backend addresses',
    'Class:CloudManagedLoadBalancer/Attribute:backend_lan_id' => 'Backend LAN',
    'Class:CloudManagedLoadBalancer/Attribute:listener_addresses_list' => 'Listener addresses',
    'Class:CloudManagedLoadBalancer/Attribute:listener_lan_id' => 'Listener LAN',

    'Class:CloudManagedLoadBalancer/Check:LansInCloud' => 'Both LANs must belong to this virtual datacenter.',

    'Class:CloudNetworkLoadBalancer' => 'Cloud network load balancer',
    'Class:CloudNetworkLoadBalancer/Attribute:rules_list' => 'Forwarding rules',

    'Class:CloudNetworkLoadBalancer/UniquenessRule:load_balancer_id_in_cloud' => 'This load balancer ID is already used in this virtual datacenter.',

    'Class:CloudNetworkLoadBalancerBackendAddress' => 'Load balancer backend address',
    'Class:CloudNetworkLoadBalancerBackendAddress/Attribute:address' => 'IP address',
    'Class:CloudNetworkLoadBalancerBackendAddress/Attribute:load_balancer_id' => 'Load balancer',
    'Class:CloudNetworkLoadBalancerBackendAddress/Attribute:org_id' => 'Organization',

    'Class:CloudNetworkLoadBalancerBackendAddress/UniquenessRule:host_on_load_balancer' => 'This load balancer already uses this backend address.',

    'Class:CloudNetworkLoadBalancerForwardingRule' => 'NLB forwarding rule',
    'CloudNetworkLoadBalancerForwardingRule:Listener' => 'Listener',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:algorithm' => 'Distribution algorithm',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:algorithm/Value:least_connection' => 'Least connections',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:algorithm/Value:random' => 'Random',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:algorithm/Value:round_robin' => 'Round robin',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:algorithm/Value:source_ip' => 'Source IP',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:listener_address_id' => 'Listener address',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:listener_port' => 'Listener port',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:load_balancer_id' => 'Network load balancer',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:name' => 'Name',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:org_id' => 'Organization',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:protocol' => 'Protocol',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:protocol/Value:http' => 'HTTP',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:protocol/Value:tcp' => 'TCP',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:provider_resource_id' => 'Provider resource ID',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:targets_list' => 'Targets',

    'Class:CloudNetworkLoadBalancerForwardingRule/UniquenessRule:rule_on_balancer' => 'This load balancer already has a rule with this provider resource ID.',
    'Class:CloudNetworkLoadBalancerForwardingRule/Check:InvalidPort' => 'The listener port must be between 1 and 65535.',
    'Class:CloudNetworkLoadBalancerForwardingRule/Check:ListenerOnBalancer' => 'Choose a listener address assigned to this load balancer.',

    'Class:CloudNetworkLoadBalancerListenerAddress' => 'Load balancer listener address',
    'Class:CloudNetworkLoadBalancerListenerAddress/Attribute:address' => 'IP address',
    'Class:CloudNetworkLoadBalancerListenerAddress/Attribute:load_balancer_id' => 'Load balancer',
    'Class:CloudNetworkLoadBalancerListenerAddress/Attribute:org_id' => 'Organization',

    'Class:CloudNetworkLoadBalancerListenerAddress/UniquenessRule:host_on_load_balancer' => 'This load balancer already uses this listener address.',
    'Class:CloudNetworkLoadBalancerListenerAddress/Check:ListenerInUse' => 'A forwarding rule uses this listener address.',

    'Class:CloudNetworkLoadBalancerRuleTarget' => 'Forwarding rule target',
    'CloudNetworkLoadBalancerRuleTarget:Endpoint' => 'Endpoint',
    'Class:CloudNetworkLoadBalancerRuleTarget/Attribute:address' => 'Target address',
    'Class:CloudNetworkLoadBalancerRuleTarget/Attribute:org_id' => 'Organization',
    'Class:CloudNetworkLoadBalancerRuleTarget/Attribute:port' => 'Target port',
    'Class:CloudNetworkLoadBalancerRuleTarget/Attribute:rule_id' => 'Forwarding rule',
    'Class:CloudNetworkLoadBalancerRuleTarget/Attribute:weight' => 'Weight',

    'Class:CloudNetworkLoadBalancerRuleTarget/UniquenessRule:endpoint_on_rule' => 'This rule already targets that address and port.',
    'Class:CloudNetworkLoadBalancerRuleTarget/Check:InvalidAddress' => 'Enter a canonical IPv4 or IPv6 host address.',
    'Class:CloudNetworkLoadBalancerRuleTarget/Check:InvalidEndpoint' => 'Use a port from 1 to 65535 and a weight from 0 to 256.',

    'Class:lnkCloudClassicLoadBalancerToLogicalInterface' => 'Classic load balancer membership',
    'Class:lnkCloudClassicLoadBalancerToLogicalInterface/Attribute:load_balancer_id' => 'Classic load balancer',
    'Class:lnkCloudClassicLoadBalancerToLogicalInterface/Attribute:load_balancer_name' => 'Load balancer name',
    'Class:lnkCloudClassicLoadBalancerToLogicalInterface/Attribute:logicalinterface_id' => 'Network interface',
    'Class:lnkCloudClassicLoadBalancerToLogicalInterface/Attribute:logicalinterface_name' => 'Network interface name',

    'Class:lnkCloudClassicLoadBalancerToLogicalInterface/UniquenessRule:no_duplicate' => 'This interface already belongs to this load balancer.',

    // VPN gateways, connections and peers.
    'Class:CloudIpsecGateway' => 'Cloud IPsec gateway',
    'Class:CloudIpsecGateway+' => 'IPsec VPN gateway in a virtual datacenter.',
    'Class:CloudIpsecGateway/Attribute:ike_version' => 'IKE version',

    'Class:CloudIpsecTunnel' => 'IPsec tunnel',
    'Class:CloudIpsecTunnel/Attribute:local_cidrs' => 'Local traffic selectors',
    'Class:CloudIpsecTunnel/Attribute:remote_cidrs' => 'Remote traffic selectors',

    'Class:CloudVpnConnection' => 'VPN connection',
    'Class:CloudVpnConnection/Attribute:description' => 'Description',
    'Class:CloudVpnConnection/Attribute:endpoint_host' => 'Remote host',
    'Class:CloudVpnConnection/Attribute:name' => 'Name',
    'Class:CloudVpnConnection/Attribute:org_id' => 'Organization',
    'Class:CloudVpnConnection/Attribute:provider_resource_id' => 'Provider resource ID',
    'Class:CloudVpnConnection/Attribute:remote_cidrs' => 'Remote networks',
    'Class:CloudVpnConnection/Attribute:vpn_gateway_id' => 'VPN gateway',

    'Class:CloudVpnConnection/UniquenessRule:connection_on_gateway' => 'This gateway already has a connection with this provider resource ID.',
    'Class:CloudVpnConnection/Check:GatewayProtocol' => 'Select a gateway of the same VPN protocol.',

    'Class:CloudVpnGateway' => 'Cloud VPN gateway',
    'Class:CloudVpnGateway+' => 'VPN gateway for a virtual datacenter.',
    'Class:CloudVpnGateway/Attribute:connections_list' => 'VPN connections',
    'Class:CloudVpnGateway/Attribute:lan_attachments_list' => 'LAN attachments',
    'Class:CloudVpnGateway/Attribute:public_endpoint' => 'Public endpoint',

    'Class:CloudVpnGateway/UniquenessRule:gateway_id_in_cloud' => 'This VPN gateway ID is already in use in this virtual datacenter.',

    'Class:CloudVpnGatewayInterfaceAddress' => 'WireGuard interface address',
    'Class:CloudVpnGatewayInterfaceAddress/Attribute:address' => 'IP address',
    'Class:CloudVpnGatewayInterfaceAddress/Attribute:org_id' => 'Organization',
    'Class:CloudVpnGatewayInterfaceAddress/Attribute:vpn_gateway_id' => 'WireGuard gateway',

    'Class:CloudVpnGatewayInterfaceAddress/UniquenessRule:host_on_gateway' => 'This host address is already assigned to this VPN interface.',

    'Class:CloudVpnGatewayLan' => 'VPN gateway LAN attachment',
    'Class:CloudVpnGatewayLan+' => 'Connects a VPN gateway to a LAN in the same virtual datacenter.',
    'Class:CloudVpnGatewayLan/Attribute:addresses_list' => 'LAN addresses',
    'Class:CloudVpnGatewayLan/Attribute:cloud_lan_id' => 'Cloud LAN',
    'Class:CloudVpnGatewayLan/Attribute:org_id' => 'Organization',
    'Class:CloudVpnGatewayLan/Attribute:vpn_gateway_id' => 'VPN gateway',

    'Class:CloudVpnGatewayLan/UniquenessRule:gateway_lan_pair' => 'This VPN gateway is already attached to this LAN.',

    'Class:CloudVpnGatewayLanAddress' => 'VPN gateway LAN address',
    'Class:CloudVpnGatewayLanAddress/Attribute:address' => 'IP address',
    'Class:CloudVpnGatewayLanAddress/Attribute:attachment_id' => 'LAN attachment',
    'Class:CloudVpnGatewayLanAddress/Attribute:org_id' => 'Organization',

    'Class:CloudVpnGatewayLanAddress/UniquenessRule:host_on_attachment' => 'This host address is already assigned to this LAN attachment.',

    'Class:CloudWireGuardGateway' => 'Cloud WireGuard gateway',
    'Class:CloudWireGuardGateway+' => 'WireGuard VPN gateway in a virtual datacenter.',
    'Class:CloudWireGuardGateway/Attribute:interface_addresses_list' => 'Interface addresses',
    'Class:CloudWireGuardGateway/Attribute:listen_port' => 'UDP listen port',

    'Class:CloudWireGuardPeer' => 'WireGuard peer',
    'Class:CloudWireGuardPeer/Attribute:endpoint_port' => 'Remote port',
    'Class:CloudWireGuardPeer/Attribute:remote_cidrs' => 'Allowed IPs',

    'Class:CloudWireGuardPeer/Check:EndpointPort' => 'Endpoint ports must range from 1 to 65535.',

    // Security groups and firewall rules.
    'Class:CloudFirewallRule' => 'Firewall rule',
    'CloudFirewallRule:Traffic' => 'Traffic matching',
    'Class:CloudFirewallRule/Attribute:direction' => 'Direction',
    'Class:CloudFirewallRule/Attribute:direction/Value:egress' => 'Egress',
    'Class:CloudFirewallRule/Attribute:direction/Value:ingress' => 'Ingress',
    'Class:CloudFirewallRule/Attribute:icmp_code' => 'ICMP code',
    'Class:CloudFirewallRule/Attribute:icmp_type' => 'ICMP type',
    'Class:CloudFirewallRule/Attribute:ip_version' => 'IP version',
    'Class:CloudFirewallRule/Attribute:ip_version/Value:ipv4' => 'IPv4',
    'Class:CloudFirewallRule/Attribute:ip_version/Value:ipv6' => 'IPv6',
    'Class:CloudFirewallRule/Attribute:logicalinterface_id' => 'Logical interface',
    'Class:CloudFirewallRule/Attribute:name' => 'Name',
    'Class:CloudFirewallRule/Attribute:port_range_end' => 'Last port',
    'Class:CloudFirewallRule/Attribute:port_range_start' => 'First port',
    'Class:CloudFirewallRule/Attribute:protocol' => 'Protocol',
    'Class:CloudFirewallRule/Attribute:protocol/Value:ah' => 'AH',
    'Class:CloudFirewallRule/Attribute:protocol/Value:any' => 'Any',
    'Class:CloudFirewallRule/Attribute:protocol/Value:esp' => 'ESP',
    'Class:CloudFirewallRule/Attribute:protocol/Value:gre' => 'GRE',
    'Class:CloudFirewallRule/Attribute:protocol/Value:icmp' => 'ICMP',
    'Class:CloudFirewallRule/Attribute:protocol/Value:icmpv6' => 'ICMPv6',
    'Class:CloudFirewallRule/Attribute:protocol/Value:tcp' => 'TCP',
    'Class:CloudFirewallRule/Attribute:protocol/Value:udp' => 'UDP',
    'Class:CloudFirewallRule/Attribute:protocol/Value:vrrp' => 'VRRP',
    'Class:CloudFirewallRule/Attribute:provider_resource_id' => 'Provider resource ID',
    'Class:CloudFirewallRule/Attribute:security_group_id' => 'Security group',
    'Class:CloudFirewallRule/Attribute:source_ip' => 'Source IP or prefix',
    'Class:CloudFirewallRule/Attribute:source_mac' => 'Source MAC address',
    'Class:CloudFirewallRule/Attribute:target_ip' => 'Destination IP or prefix',

    'Class:CloudFirewallRule/UniquenessRule:rule_id_on_owner' => 'This security group or interface already has a rule with this provider resource ID.',
    'Class:CloudFirewallRule/Check:Owner' => 'Select exactly one security group or logical interface.',

    'Class:CloudSecurityGroup' => 'Security group',
    'Class:CloudSecurityGroup/Attribute:firewall_rules_list' => 'Firewall rules',
    'Class:CloudSecurityGroup/Attribute:logicalinterfaces_list' => 'Logical interfaces',
    'Class:CloudSecurityGroup/Attribute:virtualmachines_list' => 'Virtual machines',

    'Class:CloudSecurityGroup/UniquenessRule:group_id_in_cloud' => 'This security group ID is already in use in this virtual datacenter.',

    'Class:lnkCloudSecurityGroupToLogicalInterface' => 'Security group / logical interface',
    'Class:lnkCloudSecurityGroupToLogicalInterface/Attribute:logicalinterface_id' => 'Logical interface',
    'Class:lnkCloudSecurityGroupToLogicalInterface/Attribute:logicalinterface_name' => 'Interface name',
    'Class:lnkCloudSecurityGroupToLogicalInterface/Attribute:security_group_id' => 'Security group',
    'Class:lnkCloudSecurityGroupToLogicalInterface/Attribute:security_group_name' => 'Security group name',

    'Class:lnkCloudSecurityGroupToLogicalInterface/UniquenessRule:no_duplicate' => 'This membership already exists.',

    'Class:lnkCloudSecurityGroupToVirtualMachine' => 'Security group / virtual machine',
    'Class:lnkCloudSecurityGroupToVirtualMachine/Attribute:security_group_id' => 'Security group',
    'Class:lnkCloudSecurityGroupToVirtualMachine/Attribute:security_group_name' => 'Security group name',
    'Class:lnkCloudSecurityGroupToVirtualMachine/Attribute:virtualmachine_id' => 'Virtual machine',
    'Class:lnkCloudSecurityGroupToVirtualMachine/Attribute:virtualmachine_name' => 'Virtual machine name',

    'Class:lnkCloudSecurityGroupToVirtualMachine/UniquenessRule:no_duplicate' => 'This membership already exists.',
]);
