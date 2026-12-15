<?php

/**
 * English labels for Cloud network inventory links to TeemIP objects.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

Dict::Add('EN US', 'English', 'English', [
    'Class:Cloud/Attribute:ip_objects_list' => 'IP blocks and subnets',
    'Class:Cloud/Attribute:ip_objects_list+' => 'TeemIP blocks and subnets assigned to this Cloud.',

    'Class:CloudClassicLoadBalancer/Attribute:ip_address_id' => 'IP address',

    'Class:CloudDatabaseService/Attribute:ipaddress_id' => 'IP address',
    'Class:CloudDatabaseService/Attribute:ipaddress_id+' => 'IPv4 or IPv6 address for client connections.',

    'Class:CloudLan/Attribute:ip_subnets_list' => 'IP subnets',

    'Class:CloudLoadBalancerTargetGroupMember/Attribute:ipaddress_id' => 'Target address',

    'Class:CloudNatGatewayLanAddress/Attribute:ipaddress_id' => 'IP address',
    'Class:CloudNatGatewayLanAddress/Attribute:ipaddress_id+' => 'LAN-side address in the gateway’s organization.',

    'Class:CloudNatGatewayPublicAddress/Attribute:ipaddress_id' => 'IP address',
    'Class:CloudNatGatewayPublicAddress/Attribute:ipaddress_id+' => 'Public address in the gateway’s organization.',

    'Class:CloudNetworkLoadBalancerBackendAddress/Attribute:ipaddress_id' => 'IP address',

    'Class:CloudNetworkLoadBalancerListenerAddress/Attribute:ipaddress_id' => 'IP address',

    'Class:CloudNetworkLoadBalancerRuleTarget/Attribute:ipaddress_id' => 'Target address',

    'Class:CloudVpnGateway/Attribute:public_endpoint_id' => 'Public endpoint',

    'Class:CloudVpnGatewayInterfaceAddress/Attribute:ipaddress_id' => 'IP address',

    'Class:CloudVpnGatewayLanAddress/Attribute:ipaddress_id' => 'IP address',

    'Class:IPSubnet/Attribute:cloud_lans_list' => 'Cloud LANs',

    'Class:lnkCloudLanToIPSubnet' => 'Cloud LAN to IP subnet',
    'Class:lnkCloudLanToIPSubnet/Attribute:cloudlan_id' => 'Cloud LAN',
    'Class:lnkCloudLanToIPSubnet/Attribute:ipsubnet_id' => 'IP subnet',

    'Class:lnkCloudLanToIPSubnet/UniquenessRule:no_duplicate' => 'This subnet is already linked to this LAN.',
    'Class:lnkCloudLanToIPSubnet/UniquenessRule:no_duplicate+' => 'A LAN and subnet can be linked only once.',

    'Class:lnkCloudToIPObject' => 'Cloud to IP object',
    'Class:lnkCloudToIPObject+' => 'Links a Cloud to a TeemIP block or subnet.',
    'Class:lnkCloudToIPObject/Attribute:cloud_id' => 'Cloud',
    'Class:lnkCloudToIPObject/Attribute:ipobject_id' => 'IP block or subnet',

    'Class:lnkCloudToIPObject/UniquenessRule:no_duplicate' => 'This IP object is already linked to the Cloud.',
    'Class:lnkCloudToIPObject/UniquenessRule:no_duplicate+' => 'A block or subnet can be linked only once per Cloud.',
]);
