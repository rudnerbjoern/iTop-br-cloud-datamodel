<?php

/**
 * French labels for Cloud network inventory links to TeemIP objects.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

Dict::Add('FR FR', 'French', 'Français', [
    'Class:Cloud/Attribute:ip_objects_list' => 'Blocs IP et sous-réseaux',
    'Class:Cloud/Attribute:ip_objects_list+' => 'Blocs et sous-réseaux TeemIP associés à ce nuage.',
    'Class:CloudVpnGateway/Attribute:public_endpoint_id' => 'Point de terminaison public',
    'Class:CloudVpnGatewayInterfaceAddress/Attribute:ipaddress_id' => 'Adresse de l’interface WireGuard',
    'Class:CloudLan/Attribute:ip_subnets_list' => 'Sous-réseaux IP',
    'Class:IPSubnet/Attribute:cloud_lans_list' => 'LAN cloud',
    'Class:lnkCloudLanToIPSubnet' => 'Lien entre un LAN cloud et un sous-réseau IP',
    'Class:lnkCloudLanToIPSubnet/Attribute:cloudlan_id' => 'LAN cloud',
    'Class:lnkCloudLanToIPSubnet/Attribute:ipsubnet_id' => 'Sous-réseau IP',
    'Class:lnkCloudLanToIPSubnet/UniquenessRule:no_duplicate' => 'Ce sous-réseau est déjà associé à ce LAN.',
    'Class:lnkCloudLanToIPSubnet/UniquenessRule:no_duplicate+' => 'Un LAN et un sous-réseau ne peuvent être associés qu’une seule fois.',
    'Class:lnkCloudToIPObject' => 'Lien entre un nuage et un objet IP',
    'Class:lnkCloudToIPObject+' => 'Association entre un nuage et un bloc ou un sous-réseau TeemIP.',
    'Class:lnkCloudToIPObject/Attribute:cloud_id' => 'Nuage',
    'Class:lnkCloudToIPObject/Attribute:ipobject_id' => 'Bloc IP ou sous-réseau',
    'Class:lnkCloudToIPObject/UniquenessRule:no_duplicate' => 'Cet objet IP est déjà associé à ce nuage.',
    'Class:lnkCloudToIPObject/UniquenessRule:no_duplicate+' => 'Chaque bloc ou sous-réseau ne peut être associé qu’une seule fois à un même nuage.',
    'Class:CloudNatGatewayLanAddress/Attribute:ipaddress_id' => 'Adresse de l’hôte',
    'Class:CloudNatGatewayLanAddress/Attribute:ipaddress_id+' => 'Adresse IP de l’organisation propriétaire de cette passerelle.',

    'Class:CloudNatGatewayPublicAddress/Attribute:ipaddress_id' => 'Adresse de l’hôte',
    'Class:CloudNatGatewayPublicAddress/Attribute:ipaddress_id+' => 'Adresse IP de l’organisation propriétaire de cette passerelle.',

    'Class:CloudDatabaseService/Attribute:ipaddress_id' => 'Adresse hôte',
    'Class:CloudDatabaseService/Attribute:ipaddress_id+' => 'Adresse IPv4 ou IPv6 du service de base de données.',
    'Class:CloudNetworkLoadBalancerListenerAddress/Attribute:ipaddress_id' => 'Adresse hôte',
    'Class:CloudNetworkLoadBalancerBackendAddress/Attribute:ipaddress_id' => 'Adresse hôte',
    'Class:CloudNetworkLoadBalancerRuleTarget/Attribute:ipaddress_id' => 'Adresse cible',
    'Class:CloudClassicLoadBalancer/Attribute:ip_address_id' => 'Adresse IP',
    'Class:CloudLoadBalancerTargetGroupMember/Attribute:ipaddress_id' => 'Adresse cible',
]);
