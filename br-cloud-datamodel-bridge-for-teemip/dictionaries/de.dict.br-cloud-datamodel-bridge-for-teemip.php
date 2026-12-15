<?php

/**
 * German labels for Cloud network inventory links to TeemIP objects.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

Dict::Add('DE DE', 'German', 'Deutsch', [
    'Class:Cloud/Attribute:ip_objects_list' => 'IP-Blöcke und Subnetze',
    'Class:Cloud/Attribute:ip_objects_list+' => 'TeemIP-Blöcke und -Subnetze dieser Cloud.',

    'Class:CloudClassicLoadBalancer/Attribute:ip_address_id' => 'IP-Adresse',

    'Class:CloudDatabaseService/Attribute:ipaddress_id' => 'IP-Adresse',
    'Class:CloudDatabaseService/Attribute:ipaddress_id+' => 'IPv4- oder IPv6-Adresse für Clientverbindungen.',

    'Class:CloudLan/Attribute:ip_subnets_list' => 'IP-Subnetze',

    'Class:CloudLoadBalancerTargetGroupMember/Attribute:ipaddress_id' => 'Zieladresse',

    'Class:CloudNatGatewayLanAddress/Attribute:ipaddress_id' => 'IP-Adresse',
    'Class:CloudNatGatewayLanAddress/Attribute:ipaddress_id+' => 'LAN-seitige Adresse in der Organisation des Gateways.',

    'Class:CloudNatGatewayPublicAddress/Attribute:ipaddress_id' => 'IP-Adresse',
    'Class:CloudNatGatewayPublicAddress/Attribute:ipaddress_id+' => 'Öffentliche Adresse in der Organisation des Gateways.',

    'Class:CloudNetworkLoadBalancerBackendAddress/Attribute:ipaddress_id' => 'IP-Adresse',

    'Class:CloudNetworkLoadBalancerListenerAddress/Attribute:ipaddress_id' => 'IP-Adresse',

    'Class:CloudNetworkLoadBalancerRuleTarget/Attribute:ipaddress_id' => 'Zieladresse',

    'Class:CloudVpnGateway/Attribute:public_endpoint_id' => 'Öffentlicher Endpunkt',

    'Class:CloudVpnGatewayInterfaceAddress/Attribute:ipaddress_id' => 'IP-Adresse',

    'Class:CloudVpnGatewayLanAddress/Attribute:ipaddress_id' => 'IP-Adresse',

    'Class:IPSubnet/Attribute:cloud_lans_list' => 'Cloud-LANs',

    'Class:lnkCloudLanToIPSubnet' => 'Zuordnung Cloud-LAN – IP-Subnetz',
    'Class:lnkCloudLanToIPSubnet/Attribute:cloudlan_id' => 'Cloud-LAN',
    'Class:lnkCloudLanToIPSubnet/Attribute:ipsubnet_id' => 'IP-Subnetz',

    'Class:lnkCloudLanToIPSubnet/UniquenessRule:no_duplicate' => 'Dieses Subnetz ist diesem LAN bereits zugeordnet.',
    'Class:lnkCloudLanToIPSubnet/UniquenessRule:no_duplicate+' => 'Jede LAN-Subnetz-Zuordnung ist nur einmal möglich.',

    'Class:lnkCloudToIPObject' => 'Zuordnung Cloud – IP-Objekt',
    'Class:lnkCloudToIPObject+' => 'Verknüpft eine Cloud mit einem TeemIP-Block oder -Subnetz.',
    'Class:lnkCloudToIPObject/Attribute:cloud_id' => 'Cloud',
    'Class:lnkCloudToIPObject/Attribute:ipobject_id' => 'IP-Block oder Subnetz',

    'Class:lnkCloudToIPObject/UniquenessRule:no_duplicate' => 'Dieses IP-Objekt ist der Cloud bereits zugeordnet.',
    'Class:lnkCloudToIPObject/UniquenessRule:no_duplicate+' => 'Ein Block oder Subnetz kann je Cloud nur einmal zugeordnet werden.',
]);
