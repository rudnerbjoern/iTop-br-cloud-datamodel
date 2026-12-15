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

    'Class:CloudDatabaseService/Attribute:ipaddress_id' => 'Adresse IP',
    'Class:CloudDatabaseService/Attribute:ipaddress_id+' => 'Adresse IPv4 ou IPv6 utilisée par les clients.',

    'Class:CloudLan/Attribute:ip_subnets_list' => 'Sous-réseaux IP',

    'Class:CloudLoadBalancerTargetGroupMember/Attribute:ipaddress_id' => 'Adresse cible',

    'Class:CloudNatGatewayLanAddress/Attribute:ipaddress_id' => 'Adresse IP',
    'Class:CloudNatGatewayLanAddress/Attribute:ipaddress_id+' => 'Adresse côté LAN dans l’organisation de la passerelle.',

    'Class:CloudNatGatewayPublicAddress/Attribute:ipaddress_id' => 'Adresse IP',
    'Class:CloudNatGatewayPublicAddress/Attribute:ipaddress_id+' => 'Adresse publique dans l’organisation de la passerelle.',

    'Class:CloudNetworkLoadBalancerBackendAddress/Attribute:ipaddress_id' => 'Adresse IP',

    'Class:CloudNetworkLoadBalancerListenerAddress/Attribute:ipaddress_id' => 'Adresse IP',

    'Class:CloudNetworkLoadBalancerRuleTarget/Attribute:ipaddress_id' => 'Adresse cible',

    'Class:CloudVpnGateway/Attribute:public_endpoint_id' => 'Point de terminaison public',

    'Class:CloudVpnGatewayInterfaceAddress/Attribute:ipaddress_id' => 'Adresse IP',

    'Class:CloudVpnGatewayLanAddress/Attribute:ipaddress_id' => 'Adresse IP',

    'Class:IPSubnet/Attribute:cloud_lans_list' => 'LAN du cloud',

    'Class:lnkCloudLanToIPSubnet' => 'Lien entre LAN du cloud et sous-réseau IP',
    'Class:lnkCloudLanToIPSubnet/Attribute:cloudlan_id' => 'LAN du cloud',
    'Class:lnkCloudLanToIPSubnet/Attribute:ipsubnet_id' => 'Sous-réseau IP',

    'Class:lnkCloudLanToIPSubnet/UniquenessRule:no_duplicate' => 'Ce sous-réseau est déjà associé à ce LAN.',
    'Class:lnkCloudLanToIPSubnet/UniquenessRule:no_duplicate+' => 'Un LAN et un sous-réseau ne peuvent être associés qu’une fois.',

    'Class:lnkCloudToIPObject' => 'Lien entre nuage et objet IP',
    'Class:lnkCloudToIPObject+' => 'Associe un nuage à un bloc ou sous-réseau TeemIP.',
    'Class:lnkCloudToIPObject/Attribute:cloud_id' => 'Nuage',
    'Class:lnkCloudToIPObject/Attribute:ipobject_id' => 'Bloc IP ou sous-réseau',

    'Class:lnkCloudToIPObject/UniquenessRule:no_duplicate' => 'Cet objet IP est déjà associé à ce nuage.',
    'Class:lnkCloudToIPObject/UniquenessRule:no_duplicate+' => 'Un bloc ou sous-réseau ne peut être associé qu’une fois au même nuage.',
]);
