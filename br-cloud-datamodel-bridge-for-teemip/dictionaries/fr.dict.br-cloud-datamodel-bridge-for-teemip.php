<?php

/**
 * French labels for Cloud network inventory links to TeemIP objects.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

Dict::Add('FR FR', 'French', 'Français', [
    'Class:Cloud/Attribute:ip_objects_list' => 'Blocs IP et sous-réseaux',
    'Class:Cloud/Attribute:ip_objects_list+' => 'Blocs et sous-réseaux TeemIP associés à ce nuage.',

    'Class:CloudClassicLoadBalancer/Attribute:ip_address_id' => 'Adresse IP',
    'Class:CloudClassicLoadBalancer/Attribute:ip_address_id+' => 'Enregistrement d’adresse TeemIP utilisé pour ce point de terminaison.',

    'Class:CloudDatabaseService/Attribute:ipaddress_id' => 'Adresse IP',
    'Class:CloudDatabaseService/Attribute:ipaddress_id+' => 'Adresse IPv4 ou IPv6 utilisée par les clients.',

    'Class:CloudLan/Attribute:ip_subnets_list' => 'Sous-réseaux IP',
    'Class:CloudLan/Attribute:ip_subnets_list+' => 'Sous-réseaux TeemIP associés à ce LAN cloud.',

    'Class:CloudLoadBalancerTargetGroupMember/Attribute:ipaddress_id' => 'Adresse cible',
    'Class:CloudLoadBalancerTargetGroupMember/Attribute:ipaddress_id+' => 'Enregistrement d’adresse TeemIP utilisé pour ce point de terminaison.',

    'Class:CloudNatGatewayLanAddress/Attribute:ipaddress_id' => 'Adresse IP',
    'Class:CloudNatGatewayLanAddress/Attribute:ipaddress_id+' => 'Adresse côté LAN dans l’organisation de la passerelle.',

    'Class:CloudNatGatewayPublicAddress/Attribute:ipaddress_id' => 'Adresse IP',
    'Class:CloudNatGatewayPublicAddress/Attribute:ipaddress_id+' => 'Adresse publique dans l’organisation de la passerelle.',

    'Class:CloudNetworkLoadBalancerBackendAddress/Attribute:ipaddress_id' => 'Adresse IP',
    'Class:CloudNetworkLoadBalancerBackendAddress/Attribute:ipaddress_id+' => 'Enregistrement d’adresse TeemIP utilisé pour ce point de terminaison.',

    'Class:CloudNetworkLoadBalancerListenerAddress/Attribute:ipaddress_id' => 'Adresse IP',
    'Class:CloudNetworkLoadBalancerListenerAddress/Attribute:ipaddress_id+' => 'Enregistrement d’adresse TeemIP utilisé pour ce point de terminaison.',

    'Class:CloudNetworkLoadBalancerRuleTarget/Attribute:ipaddress_id' => 'Adresse cible',
    'Class:CloudNetworkLoadBalancerRuleTarget/Attribute:ipaddress_id+' => 'Enregistrement d’adresse TeemIP utilisé pour ce point de terminaison.',

    'Class:CloudVpnGateway/Attribute:public_endpoint_id' => 'Point de terminaison public',
    'Class:CloudVpnGateway/Attribute:public_endpoint_id+' => 'Enregistrement d’adresse TeemIP du point de terminaison public de la passerelle VPN.',

    'Class:CloudVpnGatewayInterfaceAddress/Attribute:ipaddress_id' => 'Adresse IP',
    'Class:CloudVpnGatewayInterfaceAddress/Attribute:ipaddress_id+' => 'Enregistrement d’adresse TeemIP utilisé pour ce point de terminaison.',

    'Class:CloudVpnGatewayLanAddress/Attribute:ipaddress_id' => 'Adresse IP',
    'Class:CloudVpnGatewayLanAddress/Attribute:ipaddress_id+' => 'Enregistrement d’adresse TeemIP utilisé pour ce point de terminaison.',

    'Class:IPSubnet/Attribute:cloud_lans_list' => 'LAN du cloud',
    'Class:IPSubnet/Attribute:cloud_lans_list+' => 'LAN cloud associés à ce sous-réseau TeemIP.',

    'Class:lnkCloudLanToIPSubnet' => 'Lien entre LAN du cloud et sous-réseau IP',
    'Class:lnkCloudLanToIPSubnet+' => 'Associe un sous-réseau TeemIP à un LAN cloud.',
    'Class:lnkCloudLanToIPSubnet/Attribute:cloudlan_id' => 'LAN du cloud',
    'Class:lnkCloudLanToIPSubnet/Attribute:cloudlan_id+' => 'LAN cloud auquel le sous-réseau est associé.',
    'Class:lnkCloudLanToIPSubnet/Attribute:ipsubnet_id' => 'Sous-réseau IP',
    'Class:lnkCloudLanToIPSubnet/Attribute:ipsubnet_id+' => 'Sous-réseau TeemIP associé au LAN cloud lié.',

    'Class:lnkCloudLanToIPSubnet/UniquenessRule:no_duplicate' => 'Ce sous-réseau est déjà associé à ce LAN.',
    'Class:lnkCloudLanToIPSubnet/UniquenessRule:no_duplicate+' => 'Un LAN et un sous-réseau ne peuvent être associés qu’une fois.',

    'Class:lnkCloudToIPObject' => 'Lien entre nuage et objet IP',
    'Class:lnkCloudToIPObject+' => 'Associe un nuage à un bloc ou sous-réseau TeemIP.',
    'Class:lnkCloudToIPObject/Attribute:cloud_id' => 'Nuage',
    'Class:lnkCloudToIPObject/Attribute:cloud_id+' => 'Centre de données virtuel auquel l’espace d’adressage est associé.',
    'Class:lnkCloudToIPObject/Attribute:ipobject_id' => 'Bloc IP ou sous-réseau',
    'Class:lnkCloudToIPObject/Attribute:ipobject_id+' => 'Bloc ou sous-réseau TeemIP associé au centre de données virtuel.',

    'Class:lnkCloudToIPObject/UniquenessRule:no_duplicate' => 'Cet objet IP est déjà associé à ce nuage.',
    'Class:lnkCloudToIPObject/UniquenessRule:no_duplicate+' => 'Un bloc ou sous-réseau ne peut être associé qu’une fois au même nuage.',
]);
