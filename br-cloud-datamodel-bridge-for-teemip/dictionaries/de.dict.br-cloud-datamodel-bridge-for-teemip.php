<?php

/**
 * German labels for Cloud network inventory links to TeemIP objects.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

Dict::Add('DE DE', 'German', 'Deutsch', [
    'Class:Cloud/Attribute:ip_objects_list' => 'IP-Blöcke und Subnetze',
    'Class:Cloud/Attribute:ip_objects_list+' => 'TeemIP-Blöcke und -Subnetze, die dieser Cloud zugeordnet sind.',
    'Class:CloudLan/Attribute:ip_subnets_list' => 'IP-Subnetze',
    'Class:IPSubnet/Attribute:cloud_lans_list' => 'Cloud-LANs',
    'Class:lnkCloudLanToIPSubnet' => 'Cloud-LAN zu IP-Subnetz',
    'Class:lnkCloudLanToIPSubnet/Attribute:cloudlan_id' => 'Cloud-LAN',
    'Class:lnkCloudLanToIPSubnet/Attribute:ipsubnet_id' => 'IP-Subnetz',
    'Class:lnkCloudLanToIPSubnet/UniquenessRule:no_duplicate' => 'Dieses Subnetz ist diesem LAN bereits zugeordnet.',
    'Class:lnkCloudLanToIPSubnet/UniquenessRule:no_duplicate+' => 'Ein LAN und ein Subnetz können einander nur einmal zugeordnet werden.',
    'Class:lnkCloudToIPObject' => 'Cloud zu IP-Objekt',
    'Class:lnkCloudToIPObject+' => 'Zuordnung einer Cloud zu einem TeemIP-Block oder -Subnetz.',
    'Class:lnkCloudToIPObject/Attribute:cloud_id' => 'Cloud',
    'Class:lnkCloudToIPObject/Attribute:ipobject_id' => 'IP-Block oder Subnetz',
    'Class:lnkCloudToIPObject/UniquenessRule:no_duplicate' => 'Dieses IP-Objekt ist der Cloud bereits zugeordnet.',
    'Class:lnkCloudToIPObject/UniquenessRule:no_duplicate+' => 'Jeder Block und jedes Subnetz kann einer Cloud nur einmal zugeordnet werden.',
    'Class:CloudNatGatewayLanAddress/Attribute:ipaddress_id' => 'Hostadresse',
    'Class:CloudNatGatewayLanAddress/Attribute:ipaddress_id+' => 'IP-Adresse in der Organisation des Gateways.',

    'Class:CloudNatGatewayPublicAddress/Attribute:ipaddress_id' => 'Hostadresse',
    'Class:CloudNatGatewayPublicAddress/Attribute:ipaddress_id+' => 'IP-Adresse in der Organisation des Gateways.',

    'Class:CloudNetworkLoadBalancerListenerAddress/Attribute:ipaddress_id' => 'Host-Adresse',
    'Class:CloudNetworkLoadBalancerRuleTarget/Attribute:ipaddress_id' => 'Zieladresse',
    'Class:CloudNetworkLoadBalancerBackendAddress/Attribute:ipaddress_id' => 'Host-Adresse',
    'Class:CloudVpnGateway/Attribute:public_endpoint_id' => 'Öffentlicher Endpunkt',
    'Class:CloudVpnGatewayLanAddress/Attribute:ipaddress_id' => 'LAN-seitige Hostadresse',
    'Class:CloudVpnGatewayInterfaceAddress/Attribute:ipaddress_id' => 'Hostadresse der VPN-Schnittstelle',

    'Class:CloudDatabaseService/Attribute:ipaddress_id' => 'Hostadresse',
    'Class:CloudDatabaseService/Attribute:ipaddress_id+' => 'IPv4- oder IPv6-Adresse des Datenbankdienstes.',
    'Class:CloudClassicLoadBalancer/Attribute:ip_address_id' => 'IP-Adresse',
    'Class:CloudLoadBalancerTargetGroupMember/Attribute:ipaddress_id' => 'Zieladresse',
]);
