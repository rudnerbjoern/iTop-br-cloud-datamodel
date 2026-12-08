<?php

/**
 * English labels for Cloud network inventory links to TeemIP objects.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

Dict::Add('EN US', 'English', 'English', [
    'Class:Cloud/Attribute:ip_objects_list' => 'IP blocks and subnets',
    'Class:Cloud/Attribute:ip_objects_list+' => 'TeemIP blocks and subnets associated with this Cloud.',
    'Class:CloudLan/Attribute:ip_subnets_list' => 'IP subnets',
    'Class:IPSubnet/Attribute:cloud_lans_list' => 'Cloud LANs',
    'Class:lnkCloudLanToIPSubnet' => 'Cloud LAN to IP subnet',
    'Class:lnkCloudLanToIPSubnet/Attribute:cloudlan_id' => 'Cloud LAN',
    'Class:lnkCloudLanToIPSubnet/Attribute:ipsubnet_id' => 'IP subnet',
    'Class:lnkCloudLanToIPSubnet/UniquenessRule:no_duplicate' => 'This subnet is already linked to this LAN.',
    'Class:lnkCloudLanToIPSubnet/UniquenessRule:no_duplicate+' => 'Each LAN and subnet pair can be linked only once.',
    'Class:lnkCloudToIPObject' => 'Cloud to IP object',
    'Class:lnkCloudToIPObject+' => 'Association between a Cloud and a TeemIP block or subnet.',
    'Class:lnkCloudToIPObject/Attribute:cloud_id' => 'Cloud',
    'Class:lnkCloudToIPObject/Attribute:ipobject_id' => 'IP block or subnet',
    'Class:lnkCloudToIPObject/UniquenessRule:no_duplicate' => 'This IP object is already linked to the Cloud.',
    'Class:lnkCloudToIPObject/UniquenessRule:no_duplicate+' => 'Each block or subnet can be linked only once to a given Cloud.',
    'Class:CloudNatGatewayLanAddress/Attribute:ipaddress_id' => 'Host address',
    'Class:CloudNatGatewayLanAddress/Attribute:ipaddress_id+' => 'IP address in the organization that owns this gateway.',

    'Class:CloudNatGatewayPublicAddress/Attribute:ipaddress_id' => 'Host address',
    'Class:CloudNatGatewayPublicAddress/Attribute:ipaddress_id+' => 'IP address in the organization that owns this gateway.',

    'Class:CloudNetworkLoadBalancerListenerAddress/Attribute:ipaddress_id' => 'Host address',
    'Class:CloudNetworkLoadBalancerRuleTarget/Attribute:ipaddress_id' => 'Target address',
    'Class:CloudNetworkLoadBalancerBackendAddress/Attribute:ipaddress_id' => 'Host address',
    'Class:CloudVpnGateway/Attribute:public_endpoint_id' => 'Public endpoint',
    'Class:CloudVpnGatewayLanAddress/Attribute:ipaddress_id' => 'LAN-side host address',
    'Class:CloudVpnGatewayInterfaceAddress/Attribute:ipaddress_id' => 'VPN interface host address',

    'Class:CloudDatabaseService/Attribute:ipaddress_id' => 'Host address',
    'Class:CloudDatabaseService/Attribute:ipaddress_id+' => 'IPv4 or IPv6 address of the database service.',
    'Class:CloudClassicLoadBalancer/Attribute:ip_address_id' => 'IP address',
    'Class:CloudLoadBalancerTargetGroupMember/Attribute:ipaddress_id' => 'Target address',
]);
