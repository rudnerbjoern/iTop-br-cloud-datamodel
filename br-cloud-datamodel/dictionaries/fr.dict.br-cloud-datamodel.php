<?php

/**
 * French labels for provider-neutral Cloud inventory.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

Dict::Add('FR FR', 'French', 'Français', [
    // Cloud infrastructure dashboard.
    'Menu:CloudInfrastructure' => 'Infrastructure cloud',
    'Menu:CloudInfrastructure:Network' => 'Réseau',
    'Menu:CloudInfrastructure:VpnSecurity' => 'VPN et sécurité',
    'Menu:CloudInfrastructure:LoadBalancing' => 'Répartition de charge',
    'Menu:CloudInfrastructure:Storage' => 'Stockage et sauvegarde',
    'Menu:CloudInfrastructure:Databases' => 'Bases de données',

    // Cloud and network inventory.
    'Cloud:Backup' => 'Sauvegarde',
    'Cloud:Network' => 'Réseau',
    'Cloud:Provider' => 'Fournisseur cloud',
    'Class:Cloud/Attribute:cloud_block_volumes_list' => 'Volumes bloc',
    'Class:Cloud/Attribute:cloud_network_resources_list' => 'Ressources réseau',
    'Class:Cloud/Attribute:cloud_network_resources_list+' => 'Comprend notamment les LAN, les passerelles et les répartiteurs de charge.',
    'Class:Cloud/Attribute:provider_resource_id' => 'Identifiant de ressource du fournisseur',
    'Class:Cloud/Attribute:provider_resource_id+' => 'Identifiant du centre de données chez le fournisseur.',

    'Class:CloudLan' => 'LAN du cloud',
    'Class:CloudLan+' => 'Réseau local propre à un centre de données virtuel.',
    'Class:CloudLan/Attribute:cross_connect_id' => 'Interconnexion privée',
    'Class:CloudLan/Attribute:database_services_list' => 'Services de base de données',
    'Class:CloudLan/Attribute:logical_interfaces_list' => 'Interfaces logiques',
    'Class:CloudLan/Attribute:provider_resource_id+' => 'Identifiant du LAN dans le centre de données virtuel.',
    'Class:CloudLan/Attribute:public' => 'Public',

    'Class:CloudLan/UniquenessRule:lan_id_in_cloud' => 'Cet identifiant de LAN est déjà utilisé dans ce centre de données virtuel.',
    'Class:CloudLan/UniquenessRule:lan_id_in_cloud+' => 'L’identifiant du LAN doit être unique dans le centre de données virtuel.',
    'Class:CloudLan/Check:LoadBalancerInCloud' => 'Ce LAN doit rester dans le même centre de données que le répartiteur de charge qui l’utilise.',

    'Class:CloudNetworkResource' => 'Ressource réseau du cloud',
    'Class:CloudNetworkResource+' => 'Ressource réseau dans un centre de données virtuel.',
    'Class:CloudNetworkResource/Attribute:cloud_id' => 'Centre de données virtuel',
    'Class:CloudNetworkResource/Attribute:cloud_name' => 'Nom du centre de données virtuel',
    'Class:CloudNetworkResource/Attribute:provider_resource_id' => 'Identifiant de ressource du fournisseur',
    'Class:CloudNetworkResource/Attribute:status' => 'Statut',
    'Class:CloudNetworkResource/Attribute:status/Value:implementation' => 'Implémentation',
    'Class:CloudNetworkResource/Attribute:status/Value:obsolete' => 'Obsolète',
    'Class:CloudNetworkResource/Attribute:status/Value:production' => 'Production',

    'Class:CloudPrivateCrossConnect' => 'Interconnexion privée',
    'Class:CloudPrivateCrossConnect+' => 'Connexion privée entre LAN du cloud.',
    'Class:CloudPrivateCrossConnect/Attribute:lans_list' => 'LAN connectés',
    'Class:CloudPrivateCrossConnect/Attribute:provider_resource_id' => 'Identifiant de ressource du fournisseur',
    'Class:CloudPrivateCrossConnect/Attribute:status' => 'Statut',
    'Class:CloudPrivateCrossConnect/Attribute:status/Value:implementation' => 'Implémentation',
    'Class:CloudPrivateCrossConnect/Attribute:status/Value:obsolete' => 'Obsolète',
    'Class:CloudPrivateCrossConnect/Attribute:status/Value:production' => 'Production',

    'Class:CloudPrivateCrossConnect/UniquenessRule:unique_provider_resource_id' => 'Cet identifiant de ressource est déjà attribué à une interconnexion privée.',

    // Virtual machines and interfaces.
    'Class:LogicalInterface/Attribute:classic_load_balancers_list' => 'Répartiteurs de charge classiques',
    'Class:LogicalInterface/Attribute:cloud_lan_id' => 'LAN du cloud',
    'Class:LogicalInterface/Attribute:cloud_lan_name' => 'Nom du LAN du cloud',
    'Class:LogicalInterface/Attribute:firewall_rules_list' => 'Règles de pare-feu',
    'Class:LogicalInterface/Attribute:provider_resource_id' => 'Identifiant de ressource du fournisseur',
    'Class:LogicalInterface/Attribute:security_groups_list' => 'Groupes de sécurité',

    'Class:VirtualMachine/Attribute:cloud_block_volumes_list' => 'Volumes bloc',
    'Class:VirtualMachine/Attribute:hostname' => 'Nom d’hôte',
    'Class:VirtualMachine/Attribute:hostname+' => 'Peut différer du nom de la machine virtuelle.',
    'Class:VirtualMachine/Attribute:provider_resource_id' => 'Identifiant de ressource du fournisseur',
    'Class:VirtualMachine/Attribute:provider_resource_id+' => 'Identifiant de la machine virtuelle chez le fournisseur.',
    'Class:VirtualMachine/Attribute:security_groups_list' => 'Groupes de sécurité',

    // Backup units and block volumes.
    'Class:CloudBackupUnit' => 'Unité de sauvegarde cloud',
    'Class:CloudBackupUnit+' => 'Unité de sauvegarde enregistrée pour une organisation.',
    'Class:CloudBackupUnit/Attribute:email' => 'Adresse e-mail enregistrée',
    'Class:CloudBackupUnit/Attribute:provider_resource_id' => 'Identifiant de ressource du fournisseur',
    'Class:CloudBackupUnit/Attribute:status' => 'Statut',
    'Class:CloudBackupUnit/Attribute:status/Value:implementation' => 'Implémentation',
    'Class:CloudBackupUnit/Attribute:status/Value:obsolete' => 'Obsolète',
    'Class:CloudBackupUnit/Attribute:status/Value:production' => 'Production',
    'Class:CloudBackupUnit/Attribute:volumes_list' => 'Volumes associés à la création',

    'Class:CloudBackupUnit/UniquenessRule:unique_provider_resource_id' => 'Cet identifiant de ressource est déjà attribué à une unité de sauvegarde.',

    'Class:CloudBlockVolume' => 'Volume bloc du cloud',
    'Class:CloudBlockVolume+' => 'Volume bloc dans un centre de données virtuel.',
    'Class:CloudBlockVolume/Attribute:backup_unit_id' => 'Unité de sauvegarde',
    'Class:CloudBlockVolume/Attribute:backup_unit_id+' => 'Unité de sauvegarde choisie à la création du volume.',
    'Class:CloudBlockVolume/Attribute:capacity_gb' => 'Capacité (Go)',
    'Class:CloudBlockVolume/Attribute:cloud_id' => 'Centre de données virtuel',
    'Class:CloudBlockVolume/Attribute:cloud_name' => 'Nom du centre de données virtuel',
    'Class:CloudBlockVolume/Attribute:provider_resource_id' => 'Identifiant de ressource du fournisseur',
    'Class:CloudBlockVolume/Attribute:status' => 'Statut',
    'Class:CloudBlockVolume/Attribute:status/Value:implementation' => 'Implémentation',
    'Class:CloudBlockVolume/Attribute:status/Value:obsolete' => 'Obsolète',
    'Class:CloudBlockVolume/Attribute:status/Value:production' => 'Production',
    'Class:CloudBlockVolume/Attribute:storage_class' => 'Classe de stockage',
    'Class:CloudBlockVolume/Attribute:virtualmachines_list' => 'Machines virtuelles rattachées',

    'Class:CloudBlockVolume/UniquenessRule:volume_id_in_cloud' => 'Cet identifiant de volume est déjà utilisé dans ce centre de données virtuel.',

    'Class:lnkCloudBlockVolumeToVirtualMachine' => 'Rattachement d’un volume bloc',
    'Class:lnkCloudBlockVolumeToVirtualMachine/Attribute:virtualmachine_id' => 'Machine virtuelle',
    'Class:lnkCloudBlockVolumeToVirtualMachine/Attribute:virtualmachine_name' => 'Nom de la machine virtuelle',
    'Class:lnkCloudBlockVolumeToVirtualMachine/Attribute:volume_id' => 'Volume bloc',
    'Class:lnkCloudBlockVolumeToVirtualMachine/Attribute:volume_name' => 'Nom du volume bloc',

    'Class:lnkCloudBlockVolumeToVirtualMachine/UniquenessRule:no_duplicate' => 'Ce volume est déjà rattaché à cette machine virtuelle.',

    // Managed databases.
    'Class:CloudDatabaseService' => 'Service de base de données cloud',
    'Class:CloudDatabaseService+' => 'Cluster de bases de données ou jeu de réplicas géré.',
    'Class:CloudDatabaseService/Attribute:address' => 'Adresse IP',
    'Class:CloudDatabaseService/Attribute:address+' => 'Adresse IPv4 ou IPv6 utilisée par les clients.',
    'Class:CloudDatabaseService/Attribute:backup_location' => 'Emplacement des sauvegardes',
    'Class:CloudDatabaseService/Attribute:backup_retention_days' => 'Durée de conservation (jours)',
    'Class:CloudDatabaseService/Attribute:cloud_lan_id' => 'LAN du cloud',
    'Class:CloudDatabaseService/Attribute:dns_name' => 'Nom DNS',
    'Class:CloudDatabaseService/Attribute:dns_name+' => 'Nom DNS utilisé par les clients.',
    'Class:CloudDatabaseService/Attribute:engine' => 'Moteur de base de données',
    'Class:CloudDatabaseService/Attribute:location_id' => 'Emplacement du service',
    'Class:CloudDatabaseService/Attribute:provider_id' => 'Fournisseur cloud',
    'Class:CloudDatabaseService/Attribute:provider_resource_id' => 'Identifiant de ressource du fournisseur',
    'Class:CloudDatabaseService/Attribute:snapshot_hours_utc' => 'Heures des instantanés (UTC)',
    'Class:CloudDatabaseService/Attribute:status' => 'Statut',
    'Class:CloudDatabaseService/Attribute:status/Value:implementation' => 'Implémentation',
    'Class:CloudDatabaseService/Attribute:status/Value:obsolete' => 'Obsolète',
    'Class:CloudDatabaseService/Attribute:status/Value:production' => 'Production',

    // NAT gateways.
    'Class:CloudNatGateway' => 'Passerelle NAT cloud',
    'Class:CloudNatGateway+' => 'Traduit les adresses IP dans un centre de données virtuel.',
    'Class:CloudNatGateway/Attribute:lan_attachments_list' => 'Connexions LAN',
    'Class:CloudNatGateway/Attribute:provider_resource_id+' => 'Identifiant de la passerelle dans son centre de données virtuel.',
    'Class:CloudNatGateway/Attribute:public_addresses_list' => 'Adresses IP publiques',
    'Class:CloudNatGateway/Attribute:rules_list' => 'Règles NAT',

    'Class:CloudNatGateway/UniquenessRule:gateway_id_in_cloud' => 'Cet identifiant de passerelle NAT est déjà utilisé dans ce centre de données virtuel.',
    'Class:CloudNatGateway/UniquenessRule:gateway_id_in_cloud+' => 'L’identifiant d’une passerelle NAT doit être unique dans son centre de données virtuel.',

    'Class:CloudNatGatewayLan' => 'Connexion LAN d’une passerelle NAT',
    'Class:CloudNatGatewayLan+' => 'Relie une passerelle NAT à un LAN du même centre de données virtuel.',
    'Class:CloudNatGatewayLan/Attribute:addresses_list' => 'Adresses de la passerelle',
    'Class:CloudNatGatewayLan/Attribute:cloud_lan_id' => 'LAN du cloud',
    'Class:CloudNatGatewayLan/Attribute:nat_gateway_id' => 'Passerelle NAT',
    'Class:CloudNatGatewayLan/Attribute:org_id' => 'Organisation',

    'Class:CloudNatGatewayLan/UniquenessRule:gateway_lan_pair' => 'Cette passerelle est déjà reliée à ce LAN.',

    'Class:CloudNatGatewayLanAddress' => 'Adresse LAN d’une passerelle NAT',
    'Class:CloudNatGatewayLanAddress+' => 'Adresse IP privée de la passerelle sur ce LAN.',
    'Class:CloudNatGatewayLanAddress/Attribute:address' => 'Adresse IP',
    'Class:CloudNatGatewayLanAddress/Attribute:attachment_id' => 'Connexion LAN',
    'Class:CloudNatGatewayLanAddress/Attribute:org_id' => 'Organisation',

    'Class:CloudNatGatewayLanAddress/UniquenessRule:host_on_attachment' => 'Cette adresse est déjà attribuée à cette connexion.',

    'Class:CloudNatGatewayPublicAddress' => 'Adresse publique d’une passerelle NAT',
    'Class:CloudNatGatewayPublicAddress+' => 'Adresse IP publique de la passerelle NAT.',
    'Class:CloudNatGatewayPublicAddress/Attribute:address' => 'Adresse IP',
    'Class:CloudNatGatewayPublicAddress/Attribute:nat_gateway_id' => 'Passerelle NAT',
    'Class:CloudNatGatewayPublicAddress/Attribute:org_id' => 'Organisation',

    'Class:CloudNatGatewayPublicAddress/UniquenessRule:host_on_gateway' => 'Cette adresse publique est déjà attribuée à cette passerelle.',
    'Class:CloudNatGatewayPublicAddress/Check:GatewayInUse' => 'Une règle de cette passerelle utilise cette adresse.',

    'Class:CloudNatGatewayRule' => 'Règle de passerelle NAT',
    'Class:CloudNatGatewayRule+' => 'Traduit l’adresse source des paquets qui correspondent aux critères.',
    'CloudNatGatewayRule:TrafficMatch' => 'Critères de trafic',
    'CloudNatGatewayRule:Translation' => 'Traduction de l’adresse source',
    'Class:CloudNatGatewayRule/Attribute:destination_cidr' => 'Réseau de destination (CIDR)',
    'Class:CloudNatGatewayRule/Attribute:destination_port_end' => 'Dernier port de destination',
    'Class:CloudNatGatewayRule/Attribute:destination_port_start' => 'Premier port de destination',
    'Class:CloudNatGatewayRule/Attribute:name' => 'Nom',
    'Class:CloudNatGatewayRule/Attribute:nat_gateway_id' => 'Passerelle NAT',
    'Class:CloudNatGatewayRule/Attribute:org_id' => 'Organisation',
    'Class:CloudNatGatewayRule/Attribute:protocol' => 'Protocole',
    'Class:CloudNatGatewayRule/Attribute:protocol/Value:all' => 'Tous',
    'Class:CloudNatGatewayRule/Attribute:protocol/Value:icmp' => 'ICMP',
    'Class:CloudNatGatewayRule/Attribute:protocol/Value:tcp' => 'TCP',
    'Class:CloudNatGatewayRule/Attribute:protocol/Value:udp' => 'UDP',
    'Class:CloudNatGatewayRule/Attribute:provider_resource_id' => 'Identifiant de ressource du fournisseur',
    'Class:CloudNatGatewayRule/Attribute:public_address_id' => 'Adresse source traduite',
    'Class:CloudNatGatewayRule/Attribute:rule_type' => 'Type de règle',
    'Class:CloudNatGatewayRule/Attribute:rule_type/Value:snat' => 'SNAT',
    'Class:CloudNatGatewayRule/Attribute:source_cidr' => 'Réseau source (CIDR)',

    'Class:CloudNatGatewayRule/UniquenessRule:rule_id_on_gateway' => 'Cette passerelle a déjà une règle avec cet identifiant de ressource.',
    'Class:CloudNatGatewayRule/Check:IcmpPorts' => 'Une règle ICMP ne peut pas spécifier de ports de destination.',
    'Class:CloudNatGatewayRule/Check:InvalidCidr' => '%1$s doit contenir une adresse IP avec un préfixe CIDR valide.',
    'Class:CloudNatGatewayRule/Check:InvalidPorts' => 'Les ports de destination doivent être compris entre 0 et 65535 et classés par ordre croissant.',
    'Class:CloudNatGatewayRule/Check:PublicAddressOnGateway' => 'Sélectionnez une adresse publique affectée à cette passerelle.',

    // Load balancers, listeners and targets.
    'Class:CloudApplicationLoadBalancer' => 'Répartiteur de charge applicatif cloud',
    'Class:CloudApplicationLoadBalancer/Attribute:rules_list' => 'Règles de transfert',

    'Class:CloudApplicationLoadBalancer/UniquenessRule:load_balancer_id_in_cloud' => 'Cet identifiant de répartiteur est déjà utilisé dans ce centre de données virtuel.',

    'Class:CloudApplicationLoadBalancerForwardingRule' => 'Règle de transfert ALB',
    'CloudApplicationLoadBalancerForwardingRule:Listener' => 'Écoute',
    'Class:CloudApplicationLoadBalancerForwardingRule/Attribute:http_rules_list' => 'Règles HTTP',
    'Class:CloudApplicationLoadBalancerForwardingRule/Attribute:listener_address_id' => 'Adresse d’écoute',
    'Class:CloudApplicationLoadBalancerForwardingRule/Attribute:listener_port' => 'Port d’écoute',
    'Class:CloudApplicationLoadBalancerForwardingRule/Attribute:load_balancer_id' => 'Répartiteur de charge applicatif',
    'Class:CloudApplicationLoadBalancerForwardingRule/Attribute:name' => 'Nom',
    'Class:CloudApplicationLoadBalancerForwardingRule/Attribute:org_id' => 'Organisation',
    'Class:CloudApplicationLoadBalancerForwardingRule/Attribute:protocol' => 'Protocole',
    'Class:CloudApplicationLoadBalancerForwardingRule/Attribute:protocol/Value:http' => 'HTTP',
    'Class:CloudApplicationLoadBalancerForwardingRule/Attribute:protocol/Value:https' => 'HTTPS',
    'Class:CloudApplicationLoadBalancerForwardingRule/Attribute:provider_resource_id' => 'Identifiant de ressource du fournisseur',

    'Class:CloudApplicationLoadBalancerForwardingRule/UniquenessRule:rule_on_balancer' => 'Ce répartiteur possède déjà une règle avec cet identifiant de ressource.',
    'Class:CloudApplicationLoadBalancerForwardingRule/Check:InvalidPort' => 'Le port d’écoute doit être compris entre 1 et 65535.',
    'Class:CloudApplicationLoadBalancerForwardingRule/Check:ListenerOnBalancer' => 'Choisissez une adresse d’écoute de ce répartiteur.',

    'Class:CloudApplicationLoadBalancerHttpRule' => 'Règle HTTP',
    'CloudApplicationLoadBalancerHttpRule:Action' => 'Action',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:action' => 'Action',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:action/Value:forward' => 'Transfert',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:action/Value:redirect' => 'Redirection',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:action/Value:static' => 'Réponse statique',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:conditions' => 'Conditions',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:forwarding_rule_id' => 'Règle de transfert',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:name' => 'Nom',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:org_id' => 'Organisation',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:position' => 'Ordre d’évaluation',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:redirect_location' => 'Destination de redirection',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:status_code' => 'Code de statut HTTP',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:target_group_id' => 'Groupe cible',

    'Class:CloudApplicationLoadBalancerHttpRule/UniquenessRule:name_on_forwarding_rule' => 'Ce nom est déjà utilisé dans cette règle de transfert.',
    'Class:CloudApplicationLoadBalancerHttpRule/Check:InvalidAction' => 'Le transfert exige un groupe cible, la redirection une destination et le code 301, 302, 303, 307 ou 308. Une réponse statique exige un code de 200 à 599. Laissez les autres champs d’action vides.',
    'Class:CloudApplicationLoadBalancerHttpRule/Check:InvalidPosition' => 'L’ordre d’évaluation doit être au moins égal à 1.',

    'Class:CloudClassicLoadBalancer' => 'Répartiteur de charge classique',
    'Class:CloudClassicLoadBalancer/Attribute:dhcp' => 'IP par DHCP',
    'Class:CloudClassicLoadBalancer/Attribute:ip_address' => 'Adresse IP',
    'Class:CloudClassicLoadBalancer/Attribute:logicalinterfaces_list' => 'Interfaces réseau',

    'Class:CloudClassicLoadBalancer/UniquenessRule:classic_balancer_id_in_cloud' => 'Un répartiteur classique de ce centre de données virtuel utilise déjà cet identifiant.',

    'Class:CloudLoadBalancerTargetGroup' => 'Groupe cible du répartiteur de charge',
    'Class:CloudLoadBalancerTargetGroup/Attribute:algorithm' => 'Algorithme de répartition',
    'Class:CloudLoadBalancerTargetGroup/Attribute:algorithm/Value:least_connection' => 'Moins de connexions',
    'Class:CloudLoadBalancerTargetGroup/Attribute:algorithm/Value:random' => 'Aléatoire',
    'Class:CloudLoadBalancerTargetGroup/Attribute:algorithm/Value:round_robin' => 'À tour de rôle',
    'Class:CloudLoadBalancerTargetGroup/Attribute:algorithm/Value:source_ip' => 'IP source',
    'Class:CloudLoadBalancerTargetGroup/Attribute:protocol' => 'Protocole des cibles',
    'Class:CloudLoadBalancerTargetGroup/Attribute:protocol_version' => 'Version du protocole des cibles',
    'Class:CloudLoadBalancerTargetGroup/Attribute:provider_resource_id' => 'Identifiant de ressource du fournisseur',
    'Class:CloudLoadBalancerTargetGroup/Attribute:status' => 'Statut',
    'Class:CloudLoadBalancerTargetGroup/Attribute:status/Value:implementation' => 'Implémentation',
    'Class:CloudLoadBalancerTargetGroup/Attribute:status/Value:obsolete' => 'Obsolète',
    'Class:CloudLoadBalancerTargetGroup/Attribute:status/Value:production' => 'Production',
    'Class:CloudLoadBalancerTargetGroup/Attribute:targets_list' => 'Cibles',
    'Class:CloudLoadBalancerTargetGroup/Attribute:used_by_list' => 'Utilisé par',

    'Class:CloudLoadBalancerTargetGroup/UniquenessRule:target_group_in_org' => 'Cet identifiant de ressource est déjà utilisé par un groupe cible de cette organisation.',

    'Class:CloudLoadBalancerTargetGroupMember' => 'Membre du groupe cible',
    'CloudLoadBalancerTargetGroupMember:Endpoint' => 'Point de terminaison',
    'Class:CloudLoadBalancerTargetGroupMember/Attribute:address' => 'Adresse cible',
    'Class:CloudLoadBalancerTargetGroupMember/Attribute:maintenance_enabled' => 'Mode maintenance',
    'Class:CloudLoadBalancerTargetGroupMember/Attribute:maintenance_enabled/Value:disabled' => 'Désactivé',
    'Class:CloudLoadBalancerTargetGroupMember/Attribute:maintenance_enabled/Value:enabled' => 'Activé',
    'Class:CloudLoadBalancerTargetGroupMember/Attribute:org_id' => 'Organisation',
    'Class:CloudLoadBalancerTargetGroupMember/Attribute:port' => 'Port cible',
    'Class:CloudLoadBalancerTargetGroupMember/Attribute:target_group_id' => 'Groupe cible',
    'Class:CloudLoadBalancerTargetGroupMember/Attribute:weight' => 'Poids',

    'Class:CloudLoadBalancerTargetGroupMember/UniquenessRule:endpoint_in_group' => 'Ce groupe cible contient déjà cette adresse et ce port.',
    'Class:CloudLoadBalancerTargetGroupMember/Check:InvalidAddress' => 'Saisissez une adresse hôte IPv4 ou IPv6 sous forme canonique.',
    'Class:CloudLoadBalancerTargetGroupMember/Check:InvalidEndpoint' => 'Utilisez un port de 1 à 65535 et un poids de 0 à 256.',

    'Class:CloudManagedLoadBalancer' => 'Répartiteur de charge cloud géré',
    'Class:CloudManagedLoadBalancer/Attribute:backend_addresses_list' => 'Adresses côté cibles',
    'Class:CloudManagedLoadBalancer/Attribute:backend_lan_id' => 'LAN côté cibles',
    'Class:CloudManagedLoadBalancer/Attribute:listener_addresses_list' => 'Adresses d’écoute',
    'Class:CloudManagedLoadBalancer/Attribute:listener_lan_id' => 'LAN d’écoute',

    'Class:CloudManagedLoadBalancer/Check:LansInCloud' => 'Les deux LAN doivent appartenir à ce centre de données virtuel.',

    'Class:CloudNetworkLoadBalancer' => 'Répartiteur de charge réseau cloud',
    'Class:CloudNetworkLoadBalancer/Attribute:rules_list' => 'Règles de transfert',

    'Class:CloudNetworkLoadBalancer/UniquenessRule:load_balancer_id_in_cloud' => 'Cet identifiant de répartiteur est déjà utilisé dans ce centre de données virtuel.',

    'Class:CloudNetworkLoadBalancerBackendAddress' => 'Adresse du répartiteur côté cibles',
    'Class:CloudNetworkLoadBalancerBackendAddress/Attribute:address' => 'Adresse IP',
    'Class:CloudNetworkLoadBalancerBackendAddress/Attribute:load_balancer_id' => 'Répartiteur de charge',
    'Class:CloudNetworkLoadBalancerBackendAddress/Attribute:org_id' => 'Organisation',

    'Class:CloudNetworkLoadBalancerBackendAddress/UniquenessRule:host_on_load_balancer' => 'Cette adresse est déjà attribuée au répartiteur côté cibles.',

    'Class:CloudNetworkLoadBalancerForwardingRule' => 'Règle de transfert NLB',
    'CloudNetworkLoadBalancerForwardingRule:Listener' => 'Écoute',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:algorithm' => 'Algorithme de répartition',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:algorithm/Value:least_connection' => 'Moins de connexions',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:algorithm/Value:random' => 'Aléatoire',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:algorithm/Value:round_robin' => 'À tour de rôle',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:algorithm/Value:source_ip' => 'IP source',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:listener_address_id' => 'Adresse d’écoute',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:listener_port' => 'Port d’écoute',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:load_balancer_id' => 'Répartiteur de charge réseau',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:name' => 'Nom',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:org_id' => 'Organisation',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:protocol' => 'Protocole',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:protocol/Value:http' => 'HTTP',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:protocol/Value:tcp' => 'TCP',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:provider_resource_id' => 'Identifiant de ressource du fournisseur',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:targets_list' => 'Cibles',

    'Class:CloudNetworkLoadBalancerForwardingRule/UniquenessRule:rule_on_balancer' => 'Ce répartiteur possède déjà une règle avec cet identifiant de ressource.',
    'Class:CloudNetworkLoadBalancerForwardingRule/Check:InvalidPort' => 'Le port d’écoute doit être compris entre 1 et 65535.',
    'Class:CloudNetworkLoadBalancerForwardingRule/Check:ListenerOnBalancer' => 'Choisissez une adresse d’écoute de ce répartiteur.',

    'Class:CloudNetworkLoadBalancerListenerAddress' => 'Adresse d’écoute du répartiteur',
    'Class:CloudNetworkLoadBalancerListenerAddress/Attribute:address' => 'Adresse IP',
    'Class:CloudNetworkLoadBalancerListenerAddress/Attribute:load_balancer_id' => 'Répartiteur de charge',
    'Class:CloudNetworkLoadBalancerListenerAddress/Attribute:org_id' => 'Organisation',

    'Class:CloudNetworkLoadBalancerListenerAddress/UniquenessRule:host_on_load_balancer' => 'Cette adresse d’écoute est déjà attribuée au répartiteur.',
    'Class:CloudNetworkLoadBalancerListenerAddress/Check:ListenerInUse' => 'Une règle de transfert utilise cette adresse d’écoute.',

    'Class:CloudNetworkLoadBalancerRuleTarget' => 'Cible de règle de transfert',
    'CloudNetworkLoadBalancerRuleTarget:Endpoint' => 'Point de terminaison',
    'Class:CloudNetworkLoadBalancerRuleTarget/Attribute:address' => 'Adresse cible',
    'Class:CloudNetworkLoadBalancerRuleTarget/Attribute:org_id' => 'Organisation',
    'Class:CloudNetworkLoadBalancerRuleTarget/Attribute:port' => 'Port cible',
    'Class:CloudNetworkLoadBalancerRuleTarget/Attribute:rule_id' => 'Règle de transfert',
    'Class:CloudNetworkLoadBalancerRuleTarget/Attribute:weight' => 'Poids',

    'Class:CloudNetworkLoadBalancerRuleTarget/UniquenessRule:endpoint_on_rule' => 'Cette règle contient déjà cette combinaison d’adresse et de port.',
    'Class:CloudNetworkLoadBalancerRuleTarget/Check:InvalidAddress' => 'Saisissez une adresse hôte IPv4 ou IPv6 sous forme canonique.',
    'Class:CloudNetworkLoadBalancerRuleTarget/Check:InvalidEndpoint' => 'Utilisez un port de 1 à 65535 et un poids de 0 à 256.',

    'Class:lnkCloudClassicLoadBalancerToLogicalInterface' => 'Association à un répartiteur de charge classique',
    'Class:lnkCloudClassicLoadBalancerToLogicalInterface/Attribute:load_balancer_id' => 'Répartiteur de charge classique',
    'Class:lnkCloudClassicLoadBalancerToLogicalInterface/Attribute:load_balancer_name' => 'Nom du répartiteur de charge',
    'Class:lnkCloudClassicLoadBalancerToLogicalInterface/Attribute:logicalinterface_id' => 'Interface réseau',
    'Class:lnkCloudClassicLoadBalancerToLogicalInterface/Attribute:logicalinterface_name' => 'Nom de l’interface réseau',

    'Class:lnkCloudClassicLoadBalancerToLogicalInterface/UniquenessRule:no_duplicate' => 'Cette interface est déjà associée à ce répartiteur de charge.',

    // VPN gateways, connections and peers.
    'Class:CloudIpsecGateway' => 'Passerelle IPsec cloud',
    'Class:CloudIpsecGateway+' => 'Passerelle VPN IPsec dans un centre de données virtuel.',
    'Class:CloudIpsecGateway/Attribute:ike_version' => 'Version IKE',

    'Class:CloudIpsecTunnel' => 'Tunnel IPsec',
    'Class:CloudIpsecTunnel/Attribute:local_cidrs' => 'Sélecteurs de trafic locaux',
    'Class:CloudIpsecTunnel/Attribute:remote_cidrs' => 'Sélecteurs de trafic distants',

    'Class:CloudVpnConnection' => 'Connexion VPN',
    'Class:CloudVpnConnection/Attribute:description' => 'Description',
    'Class:CloudVpnConnection/Attribute:endpoint_host' => 'Hôte distant',
    'Class:CloudVpnConnection/Attribute:name' => 'Nom',
    'Class:CloudVpnConnection/Attribute:org_id' => 'Organisation',
    'Class:CloudVpnConnection/Attribute:provider_resource_id' => 'Identifiant de ressource du fournisseur',
    'Class:CloudVpnConnection/Attribute:remote_cidrs' => 'Réseaux distants',
    'Class:CloudVpnConnection/Attribute:vpn_gateway_id' => 'Passerelle VPN',

    'Class:CloudVpnConnection/UniquenessRule:connection_on_gateway' => 'Cette passerelle possède déjà une connexion avec cet identifiant de ressource.',
    'Class:CloudVpnConnection/Check:GatewayProtocol' => 'Sélectionnez une passerelle utilisant le même protocole VPN.',

    'Class:CloudVpnGateway' => 'Passerelle VPN cloud',
    'Class:CloudVpnGateway+' => 'Passerelle VPN d’un centre de données virtuel.',
    'Class:CloudVpnGateway/Attribute:connections_list' => 'Connexions VPN',
    'Class:CloudVpnGateway/Attribute:lan_attachments_list' => 'Connexions LAN',
    'Class:CloudVpnGateway/Attribute:public_endpoint' => 'Point de terminaison public',

    'Class:CloudVpnGateway/UniquenessRule:gateway_id_in_cloud' => 'Cet identifiant de passerelle VPN est déjà utilisé dans ce centre de données virtuel.',

    'Class:CloudVpnGatewayInterfaceAddress' => 'Adresse d’interface WireGuard',
    'Class:CloudVpnGatewayInterfaceAddress/Attribute:address' => 'Adresse IP',
    'Class:CloudVpnGatewayInterfaceAddress/Attribute:org_id' => 'Organisation',
    'Class:CloudVpnGatewayInterfaceAddress/Attribute:vpn_gateway_id' => 'Passerelle WireGuard',

    'Class:CloudVpnGatewayInterfaceAddress/UniquenessRule:host_on_gateway' => 'Cette adresse d’hôte est déjà attribuée à cette interface VPN.',

    'Class:CloudVpnGatewayLan' => 'Connexion LAN d’une passerelle VPN',
    'Class:CloudVpnGatewayLan+' => 'Relie une passerelle VPN à un LAN du même centre de données virtuel.',
    'Class:CloudVpnGatewayLan/Attribute:addresses_list' => 'Adresses LAN',
    'Class:CloudVpnGatewayLan/Attribute:cloud_lan_id' => 'LAN du cloud',
    'Class:CloudVpnGatewayLan/Attribute:org_id' => 'Organisation',
    'Class:CloudVpnGatewayLan/Attribute:vpn_gateway_id' => 'Passerelle VPN',

    'Class:CloudVpnGatewayLan/UniquenessRule:gateway_lan_pair' => 'Cette passerelle VPN est déjà reliée à ce LAN.',

    'Class:CloudVpnGatewayLanAddress' => 'Adresse LAN d’une passerelle VPN',
    'Class:CloudVpnGatewayLanAddress/Attribute:address' => 'Adresse IP',
    'Class:CloudVpnGatewayLanAddress/Attribute:attachment_id' => 'Connexion LAN',
    'Class:CloudVpnGatewayLanAddress/Attribute:org_id' => 'Organisation',

    'Class:CloudVpnGatewayLanAddress/UniquenessRule:host_on_attachment' => 'Cette adresse d’hôte est déjà attribuée à cette connexion au réseau local.',

    'Class:CloudWireGuardGateway' => 'Passerelle WireGuard cloud',
    'Class:CloudWireGuardGateway+' => 'Passerelle VPN WireGuard dans un centre de données virtuel.',
    'Class:CloudWireGuardGateway/Attribute:interface_addresses_list' => 'Adresses de l’interface',
    'Class:CloudWireGuardGateway/Attribute:listen_port' => 'Port UDP d’écoute',

    'Class:CloudWireGuardPeer' => 'Pair WireGuard',
    'Class:CloudWireGuardPeer/Attribute:endpoint_port' => 'Port distant',
    'Class:CloudWireGuardPeer/Attribute:remote_cidrs' => 'Adresses IP autorisées',

    'Class:CloudWireGuardPeer/Check:EndpointPort' => 'Le port distant doit être compris entre 1 et 65535.',

    // Security groups and firewall rules.
    'Class:CloudFirewallRule' => 'Règle de pare-feu',
    'CloudFirewallRule:Traffic' => 'Critères de trafic',
    'Class:CloudFirewallRule/Attribute:direction' => 'Sens',
    'Class:CloudFirewallRule/Attribute:direction/Value:egress' => 'Sortant',
    'Class:CloudFirewallRule/Attribute:direction/Value:ingress' => 'Entrant',
    'Class:CloudFirewallRule/Attribute:icmp_code' => 'Code ICMP',
    'Class:CloudFirewallRule/Attribute:icmp_type' => 'Type ICMP',
    'Class:CloudFirewallRule/Attribute:ip_version' => 'Version IP',
    'Class:CloudFirewallRule/Attribute:ip_version/Value:ipv4' => 'IPv4',
    'Class:CloudFirewallRule/Attribute:ip_version/Value:ipv6' => 'IPv6',
    'Class:CloudFirewallRule/Attribute:logicalinterface_id' => 'Interface logique',
    'Class:CloudFirewallRule/Attribute:name' => 'Nom',
    'Class:CloudFirewallRule/Attribute:port_range_end' => 'Dernier port',
    'Class:CloudFirewallRule/Attribute:port_range_start' => 'Premier port',
    'Class:CloudFirewallRule/Attribute:protocol' => 'Protocole',
    'Class:CloudFirewallRule/Attribute:protocol/Value:ah' => 'AH',
    'Class:CloudFirewallRule/Attribute:protocol/Value:any' => 'Tous',
    'Class:CloudFirewallRule/Attribute:protocol/Value:esp' => 'ESP',
    'Class:CloudFirewallRule/Attribute:protocol/Value:gre' => 'GRE',
    'Class:CloudFirewallRule/Attribute:protocol/Value:icmp' => 'ICMP',
    'Class:CloudFirewallRule/Attribute:protocol/Value:icmpv6' => 'ICMPv6',
    'Class:CloudFirewallRule/Attribute:protocol/Value:tcp' => 'TCP',
    'Class:CloudFirewallRule/Attribute:protocol/Value:udp' => 'UDP',
    'Class:CloudFirewallRule/Attribute:protocol/Value:vrrp' => 'VRRP',
    'Class:CloudFirewallRule/Attribute:provider_resource_id' => 'Identifiant de ressource du fournisseur',
    'Class:CloudFirewallRule/Attribute:security_group_id' => 'Groupe de sécurité',
    'Class:CloudFirewallRule/Attribute:source_ip' => 'IP ou préfixe source',
    'Class:CloudFirewallRule/Attribute:source_mac' => 'Adresse MAC source',
    'Class:CloudFirewallRule/Attribute:target_ip' => 'IP ou préfixe de destination',

    'Class:CloudFirewallRule/UniquenessRule:rule_id_on_owner' => 'Cet identifiant de règle est déjà utilisé sur ce groupe de sécurité ou cette interface.',
    'Class:CloudFirewallRule/Check:Owner' => 'Sélectionnez un seul groupe de sécurité ou une seule interface logique.',

    'Class:CloudSecurityGroup' => 'Groupe de sécurité',
    'Class:CloudSecurityGroup/Attribute:firewall_rules_list' => 'Règles de pare-feu',
    'Class:CloudSecurityGroup/Attribute:logicalinterfaces_list' => 'Interfaces logiques',
    'Class:CloudSecurityGroup/Attribute:virtualmachines_list' => 'Machines virtuelles',

    'Class:CloudSecurityGroup/UniquenessRule:group_id_in_cloud' => 'Cet identifiant de groupe de sécurité est déjà utilisé dans ce centre de données virtuel.',

    'Class:lnkCloudSecurityGroupToLogicalInterface' => 'Groupe de sécurité / interface logique',
    'Class:lnkCloudSecurityGroupToLogicalInterface/Attribute:logicalinterface_id' => 'Interface logique',
    'Class:lnkCloudSecurityGroupToLogicalInterface/Attribute:logicalinterface_name' => 'Nom de l’interface',
    'Class:lnkCloudSecurityGroupToLogicalInterface/Attribute:security_group_id' => 'Groupe de sécurité',
    'Class:lnkCloudSecurityGroupToLogicalInterface/Attribute:security_group_name' => 'Nom du groupe de sécurité',

    'Class:lnkCloudSecurityGroupToLogicalInterface/UniquenessRule:no_duplicate' => 'Cette appartenance existe déjà.',

    'Class:lnkCloudSecurityGroupToVirtualMachine' => 'Groupe de sécurité / machine virtuelle',
    'Class:lnkCloudSecurityGroupToVirtualMachine/Attribute:security_group_id' => 'Groupe de sécurité',
    'Class:lnkCloudSecurityGroupToVirtualMachine/Attribute:security_group_name' => 'Nom du groupe de sécurité',
    'Class:lnkCloudSecurityGroupToVirtualMachine/Attribute:virtualmachine_id' => 'Machine virtuelle',
    'Class:lnkCloudSecurityGroupToVirtualMachine/Attribute:virtualmachine_name' => 'Nom de la machine virtuelle',

    'Class:lnkCloudSecurityGroupToVirtualMachine/UniquenessRule:no_duplicate' => 'Cette appartenance existe déjà.',
]);
