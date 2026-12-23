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
    'Class:CloudClassicLoadBalancer/Attribute:ip_address_id+' => 'Für diesen Endpunkt verwendeter TeemIP-Adresseintrag.',

    'Class:CloudDatabaseService/Attribute:ipaddress_id' => 'IP-Adresse',
    'Class:CloudDatabaseService/Attribute:ipaddress_id+' => 'IPv4- oder IPv6-Adresse für Clientverbindungen.',

    'Class:CloudLan/Attribute:ip_subnets_list' => 'IP-Subnetze',
    'Class:CloudLan/Attribute:ip_subnets_list+' => 'TeemIP-Subnetze, die diesem Cloud-LAN zugeordnet sind.',

    'Class:CloudLoadBalancerTargetGroupMember/Attribute:ipaddress_id' => 'Zieladresse',
    'Class:CloudLoadBalancerTargetGroupMember/Attribute:ipaddress_id+' => 'Für diesen Endpunkt verwendeter TeemIP-Adresseintrag.',

    'Class:CloudNatGatewayLanAddress/Attribute:ipaddress_id' => 'IP-Adresse',
    'Class:CloudNatGatewayLanAddress/Attribute:ipaddress_id+' => 'LAN-seitige Adresse in der Organisation des Gateways.',

    'Class:CloudNatGatewayPublicAddress/Attribute:ipaddress_id' => 'IP-Adresse',
    'Class:CloudNatGatewayPublicAddress/Attribute:ipaddress_id+' => 'Öffentliche Adresse in der Organisation des Gateways.',

    'Class:CloudNetworkLoadBalancerBackendAddress/Attribute:ipaddress_id' => 'IP-Adresse',
    'Class:CloudNetworkLoadBalancerBackendAddress/Attribute:ipaddress_id+' => 'Für diesen Endpunkt verwendeter TeemIP-Adresseintrag.',

    'Class:CloudNetworkLoadBalancerListenerAddress/Attribute:ipaddress_id' => 'IP-Adresse',
    'Class:CloudNetworkLoadBalancerListenerAddress/Attribute:ipaddress_id+' => 'Für diesen Endpunkt verwendeter TeemIP-Adresseintrag.',

    'Class:CloudNetworkLoadBalancerRuleTarget/Attribute:ipaddress_id' => 'Zieladresse',
    'Class:CloudNetworkLoadBalancerRuleTarget/Attribute:ipaddress_id+' => 'Für diesen Endpunkt verwendeter TeemIP-Adresseintrag.',

    'Class:CloudVpnGateway/Attribute:public_endpoint_id' => 'Öffentlicher Endpunkt',
    'Class:CloudVpnGateway/Attribute:public_endpoint_id+' => 'TeemIP-Adresseintrag für den öffentlichen Endpunkt des VPN-Gateways.',

    'Class:CloudVpnGatewayInterfaceAddress/Attribute:ipaddress_id' => 'IP-Adresse',
    'Class:CloudVpnGatewayInterfaceAddress/Attribute:ipaddress_id+' => 'Für diesen Endpunkt verwendeter TeemIP-Adresseintrag.',

    'Class:CloudVpnGatewayLanAddress/Attribute:ipaddress_id' => 'IP-Adresse',
    'Class:CloudVpnGatewayLanAddress/Attribute:ipaddress_id+' => 'Für diesen Endpunkt verwendeter TeemIP-Adresseintrag.',

    'Class:IPSubnet/Attribute:cloud_lans_list' => 'Cloud-LANs',
    'Class:IPSubnet/Attribute:cloud_lans_list+' => 'Cloud-LANs, die diesem TeemIP-Subnetz zugeordnet sind.',

    'Class:lnkCloudLanToIPSubnet' => 'Zuordnung Cloud-LAN – IP-Subnetz',
    'Class:lnkCloudLanToIPSubnet+' => 'Ordnet einem Cloud-LAN ein TeemIP-Subnetz zu.',
    'Class:lnkCloudLanToIPSubnet/Attribute:cloudlan_id' => 'Cloud-LAN',
    'Class:lnkCloudLanToIPSubnet/Attribute:cloudlan_id+' => 'Cloud-LAN, dem das Subnetz zugeordnet ist.',
    'Class:lnkCloudLanToIPSubnet/Attribute:ipsubnet_id' => 'IP-Subnetz',
    'Class:lnkCloudLanToIPSubnet/Attribute:ipsubnet_id+' => 'TeemIP-Subnetz, das dem verknüpften Cloud-LAN zugeordnet ist.',

    'Class:lnkCloudLanToIPSubnet/UniquenessRule:no_duplicate' => 'Dieses Subnetz ist diesem LAN bereits zugeordnet.',
    'Class:lnkCloudLanToIPSubnet/UniquenessRule:no_duplicate+' => 'Jede LAN-Subnetz-Zuordnung ist nur einmal möglich.',

    'Class:lnkCloudToIPObject' => 'Zuordnung Cloud – IP-Objekt',
    'Class:lnkCloudToIPObject+' => 'Verknüpft eine Cloud mit einem TeemIP-Block oder -Subnetz.',
    'Class:lnkCloudToIPObject/Attribute:cloud_id' => 'Cloud',
    'Class:lnkCloudToIPObject/Attribute:cloud_id+' => 'Virtuelles Rechenzentrum, dem der Adressbereich zugeordnet ist.',
    'Class:lnkCloudToIPObject/Attribute:ipobject_id' => 'IP-Block oder Subnetz',
    'Class:lnkCloudToIPObject/Attribute:ipobject_id+' => 'TeemIP-Block oder -Subnetz, das dem virtuellen Rechenzentrum zugeordnet ist.',

    'Class:lnkCloudToIPObject/UniquenessRule:no_duplicate' => 'Dieses IP-Objekt ist der Cloud bereits zugeordnet.',
    'Class:lnkCloudToIPObject/UniquenessRule:no_duplicate+' => 'Ein Block oder Subnetz kann je Cloud nur einmal zugeordnet werden.',
]);
