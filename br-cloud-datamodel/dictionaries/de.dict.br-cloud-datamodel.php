<?php

/**
 * German labels for provider-neutral Cloud inventory.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

Dict::Add('DE DE', 'German', 'Deutsch', [
    // Cloud infrastructure dashboard.
    'Menu:CloudInfrastructure' => 'Cloud-Infrastruktur',
    'Menu:CloudInfrastructure:Network' => 'Netzwerk',
    'Menu:CloudInfrastructure:VpnSecurity' => 'VPN und Sicherheit',
    'Menu:CloudInfrastructure:LoadBalancing' => 'Lastverteilung',
    'Menu:CloudInfrastructure:Storage' => 'Speicher und Sicherung',
    'Menu:CloudInfrastructure:Databases' => 'Datenbanken',

    // Cloud and network inventory.
    'Cloud:Backup' => 'Sicherung',
    'Cloud:Network' => 'Netzwerk',
    'Cloud:Provider' => 'Cloud-Anbieter',
    'Class:Cloud/Attribute:cloud_block_volumes_list' => 'Blockvolumes',
    'Class:Cloud/Attribute:cloud_network_resources_list' => 'Netzwerkressourcen',
    'Class:Cloud/Attribute:cloud_network_resources_list+' => 'Enthält unter anderem LANs, Gateways und Load Balancer.',
    'Class:Cloud/Attribute:provider_resource_id' => 'Ressourcen-ID beim Anbieter',
    'Class:Cloud/Attribute:provider_resource_id+' => 'Vom Anbieter vergebene ID des Rechenzentrums.',

    'Class:CloudLan' => 'Cloud-LAN',
    'Class:CloudLan+' => 'Lokales Netz innerhalb eines virtuellen Rechenzentrums.',
    'Class:CloudLan/Attribute:cross_connect_id' => 'Private Cross Connect',
    'Class:CloudLan/Attribute:database_services_list' => 'Datenbankdienste',
    'Class:CloudLan/Attribute:logical_interfaces_list' => 'Logische Schnittstellen',
    'Class:CloudLan/Attribute:provider_resource_id+' => 'LAN-ID innerhalb des virtuellen Rechenzentrums.',
    'Class:CloudLan/Attribute:public' => 'Öffentlich',

    'Class:CloudLan/UniquenessRule:lan_id_in_cloud' => 'Diese LAN-ID ist in diesem virtuellen Rechenzentrum bereits vergeben.',
    'Class:CloudLan/UniquenessRule:lan_id_in_cloud+' => 'Die LAN-ID muss je virtuellem Rechenzentrum eindeutig sein.',
    'Class:CloudLan/Check:LoadBalancerInCloud' => 'Dieses LAN muss im selben Rechenzentrum bleiben wie der Load Balancer, der es verwendet.',

    'Class:CloudNetworkResource' => 'Cloud-Netzwerkressource',
    'Class:CloudNetworkResource+' => 'Netzwerkressource in einem virtuellen Rechenzentrum.',
    'Class:CloudNetworkResource/Attribute:cloud_id' => 'Virtuelles Rechenzentrum',
    'Class:CloudNetworkResource/Attribute:cloud_name' => 'Name des virtuellen Rechenzentrums',
    'Class:CloudNetworkResource/Attribute:provider_resource_id' => 'Ressourcen-ID beim Anbieter',
    'Class:CloudNetworkResource/Attribute:status' => 'Status',
    'Class:CloudNetworkResource/Attribute:status/Value:implementation' => 'Implementierung',
    'Class:CloudNetworkResource/Attribute:status/Value:obsolete' => 'Obsolet',
    'Class:CloudNetworkResource/Attribute:status/Value:production' => 'Produktiv',

    'Class:CloudPrivateCrossConnect' => 'Private Cross Connect',
    'Class:CloudPrivateCrossConnect+' => 'Private Verbindung zwischen Cloud-LANs.',
    'Class:CloudPrivateCrossConnect/Attribute:lans_list' => 'Verbundene LANs',
    'Class:CloudPrivateCrossConnect/Attribute:provider_resource_id' => 'Ressourcen-ID beim Anbieter',
    'Class:CloudPrivateCrossConnect/Attribute:status' => 'Status',
    'Class:CloudPrivateCrossConnect/Attribute:status/Value:implementation' => 'Implementierung',
    'Class:CloudPrivateCrossConnect/Attribute:status/Value:obsolete' => 'Obsolet',
    'Class:CloudPrivateCrossConnect/Attribute:status/Value:production' => 'Produktiv',

    'Class:CloudPrivateCrossConnect/UniquenessRule:unique_provider_resource_id' => 'Diese Ressourcen-ID ist bereits einem Private Cross Connect zugeordnet.',

    // Virtual machines and interfaces.
    'Class:LogicalInterface/Attribute:classic_load_balancers_list' => 'Klassische Load Balancer',
    'Class:LogicalInterface/Attribute:cloud_lan_id' => 'Cloud-LAN',
    'Class:LogicalInterface/Attribute:cloud_lan_name' => 'Name des Cloud-LANs',
    'Class:LogicalInterface/Attribute:firewall_rules_list' => 'Firewallregeln',
    'Class:LogicalInterface/Attribute:provider_resource_id' => 'Ressourcen-ID beim Anbieter',
    'Class:LogicalInterface/Attribute:security_groups_list' => 'Sicherheitsgruppen',

    'Class:VirtualMachine/Attribute:cloud_block_volumes_list' => 'Blockvolumes',
    'Class:VirtualMachine/Attribute:hostname' => 'Hostname',
    'Class:VirtualMachine/Attribute:hostname+' => 'Kann vom Namen der VM abweichen.',
    'Class:VirtualMachine/Attribute:provider_resource_id' => 'Ressourcen-ID beim Anbieter',
    'Class:VirtualMachine/Attribute:provider_resource_id+' => 'Vom Anbieter vergebene VM-ID.',
    'Class:VirtualMachine/Attribute:security_groups_list' => 'Sicherheitsgruppen',

    // Backup units and block volumes.
    'Class:CloudBackupUnit' => 'Cloud-Backup-Einheit',
    'Class:CloudBackupUnit+' => 'Für eine Organisation registrierte Backup-Einheit.',
    'Class:CloudBackupUnit/Attribute:email' => 'Registrierte E-Mail-Adresse',
    'Class:CloudBackupUnit/Attribute:provider_resource_id' => 'Ressourcen-ID beim Anbieter',
    'Class:CloudBackupUnit/Attribute:status' => 'Status',
    'Class:CloudBackupUnit/Attribute:status/Value:implementation' => 'Implementierung',
    'Class:CloudBackupUnit/Attribute:status/Value:obsolete' => 'Obsolet',
    'Class:CloudBackupUnit/Attribute:status/Value:production' => 'Produktiv',
    'Class:CloudBackupUnit/Attribute:volumes_list' => 'Bei Bereitstellung zugeordnete Volumes',

    'Class:CloudBackupUnit/UniquenessRule:unique_provider_resource_id' => 'Diese Ressourcen-ID ist bereits einer Backup-Einheit zugeordnet.',

    'Class:CloudBlockVolume' => 'Cloud-Blockvolume',
    'Class:CloudBlockVolume+' => 'Blockspeicher in einem virtuellen Rechenzentrum.',
    'Class:CloudBlockVolume/Attribute:backup_unit_id' => 'Backup-Einheit',
    'Class:CloudBlockVolume/Attribute:backup_unit_id+' => 'Bei der Erstellung des Volumes gewählte Backup-Einheit.',
    'Class:CloudBlockVolume/Attribute:capacity_gb' => 'Kapazität (GB)',
    'Class:CloudBlockVolume/Attribute:cloud_id' => 'Virtuelles Rechenzentrum',
    'Class:CloudBlockVolume/Attribute:cloud_name' => 'Name des virtuellen Rechenzentrums',
    'Class:CloudBlockVolume/Attribute:provider_resource_id' => 'Ressourcen-ID beim Anbieter',
    'Class:CloudBlockVolume/Attribute:status' => 'Status',
    'Class:CloudBlockVolume/Attribute:status/Value:implementation' => 'Implementierung',
    'Class:CloudBlockVolume/Attribute:status/Value:obsolete' => 'Obsolet',
    'Class:CloudBlockVolume/Attribute:status/Value:production' => 'Produktiv',
    'Class:CloudBlockVolume/Attribute:storage_class' => 'Speicherklasse',
    'Class:CloudBlockVolume/Attribute:virtualmachines_list' => 'Zugeordnete virtuelle Maschinen',

    'Class:CloudBlockVolume/UniquenessRule:volume_id_in_cloud' => 'Diese Volume-ID ist in diesem virtuellen Rechenzentrum bereits vergeben.',

    'Class:lnkCloudBlockVolumeToVirtualMachine' => 'Blockvolume-Zuordnung',
    'Class:lnkCloudBlockVolumeToVirtualMachine/Attribute:virtualmachine_id' => 'Virtuelle Maschine',
    'Class:lnkCloudBlockVolumeToVirtualMachine/Attribute:virtualmachine_name' => 'Name der virtuellen Maschine',
    'Class:lnkCloudBlockVolumeToVirtualMachine/Attribute:volume_id' => 'Blockvolume',
    'Class:lnkCloudBlockVolumeToVirtualMachine/Attribute:volume_name' => 'Name des Blockvolumes',

    'Class:lnkCloudBlockVolumeToVirtualMachine/UniquenessRule:no_duplicate' => 'Dieses Blockvolume ist dieser virtuellen Maschine bereits zugeordnet.',

    // Managed databases.
    'Class:CloudDatabaseService' => 'Cloud-Datenbankdienst',
    'Class:CloudDatabaseService+' => 'Verwalteter Datenbankcluster oder Replikatsatz.',
    'Class:CloudDatabaseService/Attribute:address' => 'IP-Adresse',
    'Class:CloudDatabaseService/Attribute:address+' => 'IPv4- oder IPv6-Adresse für Clientverbindungen.',
    'Class:CloudDatabaseService/Attribute:backup_location' => 'Sicherungsstandort',
    'Class:CloudDatabaseService/Attribute:backup_retention_days' => 'Aufbewahrungsdauer (Tage)',
    'Class:CloudDatabaseService/Attribute:cloud_lan_id' => 'Cloud-LAN',
    'Class:CloudDatabaseService/Attribute:dns_name' => 'DNS-Name',
    'Class:CloudDatabaseService/Attribute:dns_name+' => 'DNS-Name für Clientverbindungen.',
    'Class:CloudDatabaseService/Attribute:engine' => 'Datenbank-Engine',
    'Class:CloudDatabaseService/Attribute:location_id' => 'Dienststandort',
    'Class:CloudDatabaseService/Attribute:provider_id' => 'Cloud-Anbieter',
    'Class:CloudDatabaseService/Attribute:provider_resource_id' => 'Ressourcen-ID beim Anbieter',
    'Class:CloudDatabaseService/Attribute:snapshot_hours_utc' => 'Snapshot-Uhrzeiten (UTC)',
    'Class:CloudDatabaseService/Attribute:status' => 'Status',
    'Class:CloudDatabaseService/Attribute:status/Value:implementation' => 'Implementierung',
    'Class:CloudDatabaseService/Attribute:status/Value:obsolete' => 'Obsolet',
    'Class:CloudDatabaseService/Attribute:status/Value:production' => 'Produktiv',

    // NAT gateways.
    'Class:CloudNatGateway' => 'Cloud-NAT-Gateway',
    'Class:CloudNatGateway+' => 'Übersetzt IP-Adressen in einem virtuellen Rechenzentrum.',
    'Class:CloudNatGateway/Attribute:lan_attachments_list' => 'LAN-Anbindungen',
    'Class:CloudNatGateway/Attribute:provider_resource_id+' => 'Gateway-ID innerhalb des virtuellen Rechenzentrums.',
    'Class:CloudNatGateway/Attribute:public_addresses_list' => 'Öffentliche IP-Adressen',
    'Class:CloudNatGateway/Attribute:rules_list' => 'NAT-Regeln',

    'Class:CloudNatGateway/UniquenessRule:gateway_id_in_cloud' => 'Diese NAT-Gateway-ID ist in diesem virtuellen Rechenzentrum bereits vergeben.',
    'Class:CloudNatGateway/UniquenessRule:gateway_id_in_cloud+' => 'Die Gateway-ID muss im virtuellen Rechenzentrum eindeutig sein.',

    'Class:CloudNatGatewayLan' => 'LAN-Anbindung eines NAT-Gateways',
    'Class:CloudNatGatewayLan+' => 'Verbindet ein NAT-Gateway mit einem LAN im selben virtuellen Rechenzentrum.',
    'Class:CloudNatGatewayLan/Attribute:addresses_list' => 'Gateway-Adressen',
    'Class:CloudNatGatewayLan/Attribute:cloud_lan_id' => 'Cloud-LAN',
    'Class:CloudNatGatewayLan/Attribute:nat_gateway_id' => 'NAT-Gateway',
    'Class:CloudNatGatewayLan/Attribute:org_id' => 'Organisation',

    'Class:CloudNatGatewayLan/UniquenessRule:gateway_lan_pair' => 'Dieses Gateway ist bereits mit diesem LAN verbunden.',

    'Class:CloudNatGatewayLanAddress' => 'LAN-Adresse eines NAT-Gateways',
    'Class:CloudNatGatewayLanAddress+' => 'Private IP-Adresse des Gateways in diesem LAN.',
    'Class:CloudNatGatewayLanAddress/Attribute:address' => 'IP-Adresse',
    'Class:CloudNatGatewayLanAddress/Attribute:attachment_id' => 'LAN-Anbindung',
    'Class:CloudNatGatewayLanAddress/Attribute:org_id' => 'Organisation',

    'Class:CloudNatGatewayLanAddress/UniquenessRule:host_on_attachment' => 'Diese Hostadresse ist der LAN-Anbindung bereits zugewiesen.',

    'Class:CloudNatGatewayPublicAddress' => 'Öffentliche Adresse eines NAT-Gateways',
    'Class:CloudNatGatewayPublicAddress+' => 'Öffentliche IP-Adresse des NAT-Gateways.',
    'Class:CloudNatGatewayPublicAddress/Attribute:address' => 'IP-Adresse',
    'Class:CloudNatGatewayPublicAddress/Attribute:nat_gateway_id' => 'NAT-Gateway',
    'Class:CloudNatGatewayPublicAddress/Attribute:org_id' => 'Organisation',

    'Class:CloudNatGatewayPublicAddress/UniquenessRule:host_on_gateway' => 'Diese öffentliche Adresse ist dem Gateway bereits zugewiesen.',
    'Class:CloudNatGatewayPublicAddress/Check:GatewayInUse' => 'Eine Regel auf diesem Gateway verwendet diese Adresse.',

    'Class:CloudNatGatewayRule' => 'NAT-Gateway-Regel',
    'Class:CloudNatGatewayRule+' => 'Übersetzt die Quelladresse passender Pakete.',
    'CloudNatGatewayRule:TrafficMatch' => 'Verkehrsfilter',
    'CloudNatGatewayRule:Translation' => 'Quelladressübersetzung',
    'Class:CloudNatGatewayRule/Attribute:destination_cidr' => 'Zielnetz (CIDR)',
    'Class:CloudNatGatewayRule/Attribute:destination_port_end' => 'Letzter Zielport',
    'Class:CloudNatGatewayRule/Attribute:destination_port_start' => 'Erster Zielport',
    'Class:CloudNatGatewayRule/Attribute:name' => 'Name',
    'Class:CloudNatGatewayRule/Attribute:nat_gateway_id' => 'NAT-Gateway',
    'Class:CloudNatGatewayRule/Attribute:org_id' => 'Organisation',
    'Class:CloudNatGatewayRule/Attribute:protocol' => 'Protokoll',
    'Class:CloudNatGatewayRule/Attribute:protocol/Value:all' => 'Alle',
    'Class:CloudNatGatewayRule/Attribute:protocol/Value:icmp' => 'ICMP',
    'Class:CloudNatGatewayRule/Attribute:protocol/Value:tcp' => 'TCP',
    'Class:CloudNatGatewayRule/Attribute:protocol/Value:udp' => 'UDP',
    'Class:CloudNatGatewayRule/Attribute:provider_resource_id' => 'Ressourcen-ID beim Anbieter',
    'Class:CloudNatGatewayRule/Attribute:public_address_id' => 'Übersetzte Quelladresse',
    'Class:CloudNatGatewayRule/Attribute:rule_type' => 'Regeltyp',
    'Class:CloudNatGatewayRule/Attribute:rule_type/Value:snat' => 'SNAT',
    'Class:CloudNatGatewayRule/Attribute:source_cidr' => 'Quellnetz (CIDR)',

    'Class:CloudNatGatewayRule/UniquenessRule:rule_id_on_gateway' => 'Dieses Gateway hat bereits eine Regel mit dieser Ressourcen-ID.',
    'Class:CloudNatGatewayRule/Check:IcmpPorts' => 'Eine ICMP-Regel kann keine Zielports angeben.',
    'Class:CloudNatGatewayRule/Check:InvalidCidr' => '%1$s erfordert eine IP-Adresse mit gültigem CIDR-Präfix.',
    'Class:CloudNatGatewayRule/Check:InvalidPorts' => 'Zielports müssen zwischen 0 und 65535 liegen und aufsteigend geordnet sein.',
    'Class:CloudNatGatewayRule/Check:PublicAddressOnGateway' => 'Wählen Sie eine öffentliche Adresse dieses Gateways.',

    // Load balancers, listeners and targets.
    'Class:CloudApplicationLoadBalancer' => 'Cloud Application Load Balancer',
    'Class:CloudApplicationLoadBalancer/Attribute:rules_list' => 'Weiterleitungsregeln',

    'Class:CloudApplicationLoadBalancer/UniquenessRule:load_balancer_id_in_cloud' => 'Diese Load-Balancer-ID wird in diesem virtuellen Rechenzentrum bereits verwendet.',

    'Class:CloudApplicationLoadBalancerForwardingRule' => 'ALB-Weiterleitungsregel',
    'CloudApplicationLoadBalancerForwardingRule:Listener' => 'Listener',
    'Class:CloudApplicationLoadBalancerForwardingRule/Attribute:http_rules_list' => 'HTTP-Regeln',
    'Class:CloudApplicationLoadBalancerForwardingRule/Attribute:listener_address_id' => 'Listener-Adresse',
    'Class:CloudApplicationLoadBalancerForwardingRule/Attribute:listener_port' => 'Listener-Port',
    'Class:CloudApplicationLoadBalancerForwardingRule/Attribute:load_balancer_id' => 'Application Load Balancer',
    'Class:CloudApplicationLoadBalancerForwardingRule/Attribute:name' => 'Name',
    'Class:CloudApplicationLoadBalancerForwardingRule/Attribute:org_id' => 'Organisation',
    'Class:CloudApplicationLoadBalancerForwardingRule/Attribute:protocol' => 'Protokoll',
    'Class:CloudApplicationLoadBalancerForwardingRule/Attribute:protocol/Value:http' => 'HTTP',
    'Class:CloudApplicationLoadBalancerForwardingRule/Attribute:protocol/Value:https' => 'HTTPS',
    'Class:CloudApplicationLoadBalancerForwardingRule/Attribute:provider_resource_id' => 'Ressourcen-ID beim Anbieter',

    'Class:CloudApplicationLoadBalancerForwardingRule/UniquenessRule:rule_on_balancer' => 'Dieser Load Balancer hat bereits eine Regel mit dieser Ressourcen-ID.',
    'Class:CloudApplicationLoadBalancerForwardingRule/Check:InvalidPort' => 'Der Listener-Port muss zwischen 1 und 65535 liegen.',
    'Class:CloudApplicationLoadBalancerForwardingRule/Check:ListenerOnBalancer' => 'Wählen Sie eine Listener-Adresse dieses Load Balancers.',

    'Class:CloudApplicationLoadBalancerHttpRule' => 'HTTP-Regel',
    'CloudApplicationLoadBalancerHttpRule:Action' => 'Aktion',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:action' => 'Aktion',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:action/Value:forward' => 'Weiterleiten',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:action/Value:redirect' => 'Umleiten',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:action/Value:static' => 'Statische Antwort',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:conditions' => 'Bedingungen',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:forwarding_rule_id' => 'Weiterleitungsregel',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:name' => 'Name',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:org_id' => 'Organisation',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:position' => 'Prüfreihenfolge',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:redirect_location' => 'Umleitungsziel',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:status_code' => 'HTTP-Statuscode',
    'Class:CloudApplicationLoadBalancerHttpRule/Attribute:target_group_id' => 'Zielgruppe',

    'Class:CloudApplicationLoadBalancerHttpRule/UniquenessRule:name_on_forwarding_rule' => 'Dieser Name wird in dieser Weiterleitungsregel bereits verwendet.',
    'Class:CloudApplicationLoadBalancerHttpRule/Check:InvalidAction' => 'Weiterleiten erfordert eine Zielgruppe, Umleiten ein Ziel und den Code 301, 302, 303, 307 oder 308. Eine statische Antwort benötigt einen Code von 200 bis 599. Lassen Sie die übrigen Aktionsfelder leer.',
    'Class:CloudApplicationLoadBalancerHttpRule/Check:InvalidPosition' => 'Die Prüfreihenfolge muss mindestens 1 sein.',

    'Class:CloudClassicLoadBalancer' => 'Klassischer Load Balancer',
    'Class:CloudClassicLoadBalancer/Attribute:dhcp' => 'IP per DHCP',
    'Class:CloudClassicLoadBalancer/Attribute:ip_address' => 'IP-Adresse',
    'Class:CloudClassicLoadBalancer/Attribute:logicalinterfaces_list' => 'Netzwerkschnittstellen',

    'Class:CloudClassicLoadBalancer/UniquenessRule:classic_balancer_id_in_cloud' => 'Ein klassischer Load Balancer in diesem virtuellen Rechenzentrum verwendet diese ID bereits.',

    'Class:CloudLoadBalancerTargetGroup' => 'Load-Balancer-Zielgruppe',
    'Class:CloudLoadBalancerTargetGroup/Attribute:algorithm' => 'Verteilungsalgorithmus',
    'Class:CloudLoadBalancerTargetGroup/Attribute:algorithm/Value:least_connection' => 'Wenigste Verbindungen',
    'Class:CloudLoadBalancerTargetGroup/Attribute:algorithm/Value:random' => 'Zufällig',
    'Class:CloudLoadBalancerTargetGroup/Attribute:algorithm/Value:round_robin' => 'Round Robin',
    'Class:CloudLoadBalancerTargetGroup/Attribute:algorithm/Value:source_ip' => 'Quell-IP',
    'Class:CloudLoadBalancerTargetGroup/Attribute:protocol' => 'Backend-Protokoll',
    'Class:CloudLoadBalancerTargetGroup/Attribute:protocol_version' => 'Backend-Protokollversion',
    'Class:CloudLoadBalancerTargetGroup/Attribute:provider_resource_id' => 'Ressourcen-ID beim Anbieter',
    'Class:CloudLoadBalancerTargetGroup/Attribute:status' => 'Status',
    'Class:CloudLoadBalancerTargetGroup/Attribute:status/Value:implementation' => 'Implementierung',
    'Class:CloudLoadBalancerTargetGroup/Attribute:status/Value:obsolete' => 'Obsolet',
    'Class:CloudLoadBalancerTargetGroup/Attribute:status/Value:production' => 'Produktiv',
    'Class:CloudLoadBalancerTargetGroup/Attribute:targets_list' => 'Ziele',
    'Class:CloudLoadBalancerTargetGroup/Attribute:used_by_list' => 'Verwendet von',

    'Class:CloudLoadBalancerTargetGroup/UniquenessRule:target_group_in_org' => 'Diese Ressourcen-ID wird in dieser Organisation bereits von einer Zielgruppe verwendet.',

    'Class:CloudLoadBalancerTargetGroupMember' => 'Zielgruppenmitglied',
    'CloudLoadBalancerTargetGroupMember:Endpoint' => 'Endpunkt',
    'Class:CloudLoadBalancerTargetGroupMember/Attribute:address' => 'Zieladresse',
    'Class:CloudLoadBalancerTargetGroupMember/Attribute:maintenance_enabled' => 'Wartungsmodus',
    'Class:CloudLoadBalancerTargetGroupMember/Attribute:maintenance_enabled/Value:disabled' => 'Deaktiviert',
    'Class:CloudLoadBalancerTargetGroupMember/Attribute:maintenance_enabled/Value:enabled' => 'Aktiviert',
    'Class:CloudLoadBalancerTargetGroupMember/Attribute:org_id' => 'Organisation',
    'Class:CloudLoadBalancerTargetGroupMember/Attribute:port' => 'Zielport',
    'Class:CloudLoadBalancerTargetGroupMember/Attribute:target_group_id' => 'Zielgruppe',
    'Class:CloudLoadBalancerTargetGroupMember/Attribute:weight' => 'Gewichtung',

    'Class:CloudLoadBalancerTargetGroupMember/UniquenessRule:endpoint_in_group' => 'Diese Zielgruppe enthält die Zieladresse mit diesem Port bereits.',
    'Class:CloudLoadBalancerTargetGroupMember/Check:InvalidAddress' => 'Geben Sie eine IPv4- oder IPv6-Hostadresse in kanonischer Form ein.',
    'Class:CloudLoadBalancerTargetGroupMember/Check:InvalidEndpoint' => 'Verwenden Sie einen Port von 1 bis 65535 und eine Gewichtung von 0 bis 256.',

    'Class:CloudManagedLoadBalancer' => 'Verwalteter Cloud Load Balancer',
    'Class:CloudManagedLoadBalancer/Attribute:backend_addresses_list' => 'Backend-Adressen',
    'Class:CloudManagedLoadBalancer/Attribute:backend_lan_id' => 'Backend-LAN',
    'Class:CloudManagedLoadBalancer/Attribute:listener_addresses_list' => 'Listener-Adressen',
    'Class:CloudManagedLoadBalancer/Attribute:listener_lan_id' => 'Listener-LAN',

    'Class:CloudManagedLoadBalancer/Check:LansInCloud' => 'Beide LANs müssen zu diesem virtuellen Rechenzentrum gehören.',

    'Class:CloudNetworkLoadBalancer' => 'Cloud Network Load Balancer',
    'Class:CloudNetworkLoadBalancer/Attribute:rules_list' => 'Weiterleitungsregeln',

    'Class:CloudNetworkLoadBalancer/UniquenessRule:load_balancer_id_in_cloud' => 'Diese Load-Balancer-ID wird in diesem virtuellen Rechenzentrum bereits verwendet.',

    'Class:CloudNetworkLoadBalancerBackendAddress' => 'Backend-Adresse des Load Balancers',
    'Class:CloudNetworkLoadBalancerBackendAddress/Attribute:address' => 'IP-Adresse',
    'Class:CloudNetworkLoadBalancerBackendAddress/Attribute:load_balancer_id' => 'Load Balancer',
    'Class:CloudNetworkLoadBalancerBackendAddress/Attribute:org_id' => 'Organisation',

    'Class:CloudNetworkLoadBalancerBackendAddress/UniquenessRule:host_on_load_balancer' => 'Diese Backend-Adresse ist dem Load Balancer bereits zugeordnet.',

    'Class:CloudNetworkLoadBalancerForwardingRule' => 'NLB-Weiterleitungsregel',
    'CloudNetworkLoadBalancerForwardingRule:Listener' => 'Listener',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:algorithm' => 'Verteilungsalgorithmus',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:algorithm/Value:least_connection' => 'Wenigste Verbindungen',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:algorithm/Value:random' => 'Zufällig',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:algorithm/Value:round_robin' => 'Round Robin',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:algorithm/Value:source_ip' => 'Quell-IP',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:listener_address_id' => 'Listener-Adresse',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:listener_port' => 'Listener-Port',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:load_balancer_id' => 'Network Load Balancer',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:name' => 'Name',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:org_id' => 'Organisation',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:protocol' => 'Protokoll',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:protocol/Value:http' => 'HTTP',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:protocol/Value:tcp' => 'TCP',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:provider_resource_id' => 'Ressourcen-ID beim Anbieter',
    'Class:CloudNetworkLoadBalancerForwardingRule/Attribute:targets_list' => 'Ziele',

    'Class:CloudNetworkLoadBalancerForwardingRule/UniquenessRule:rule_on_balancer' => 'Dieser Load Balancer hat bereits eine Regel mit dieser Ressourcen-ID.',
    'Class:CloudNetworkLoadBalancerForwardingRule/Check:InvalidPort' => 'Der Listener-Port muss zwischen 1 und 65535 liegen.',
    'Class:CloudNetworkLoadBalancerForwardingRule/Check:ListenerOnBalancer' => 'Wählen Sie eine Listener-Adresse dieses Load Balancers.',

    'Class:CloudNetworkLoadBalancerListenerAddress' => 'Listener-Adresse des Load Balancers',
    'Class:CloudNetworkLoadBalancerListenerAddress/Attribute:address' => 'IP-Adresse',
    'Class:CloudNetworkLoadBalancerListenerAddress/Attribute:load_balancer_id' => 'Load Balancer',
    'Class:CloudNetworkLoadBalancerListenerAddress/Attribute:org_id' => 'Organisation',

    'Class:CloudNetworkLoadBalancerListenerAddress/UniquenessRule:host_on_load_balancer' => 'Diese Listener-Adresse ist dem Load Balancer bereits zugeordnet.',
    'Class:CloudNetworkLoadBalancerListenerAddress/Check:ListenerInUse' => 'Eine Weiterleitungsregel verwendet diese Listener-Adresse.',

    'Class:CloudNetworkLoadBalancerRuleTarget' => 'Ziel einer Weiterleitungsregel',
    'CloudNetworkLoadBalancerRuleTarget:Endpoint' => 'Endpunkt',
    'Class:CloudNetworkLoadBalancerRuleTarget/Attribute:address' => 'Zieladresse',
    'Class:CloudNetworkLoadBalancerRuleTarget/Attribute:org_id' => 'Organisation',
    'Class:CloudNetworkLoadBalancerRuleTarget/Attribute:port' => 'Zielport',
    'Class:CloudNetworkLoadBalancerRuleTarget/Attribute:rule_id' => 'Weiterleitungsregel',
    'Class:CloudNetworkLoadBalancerRuleTarget/Attribute:weight' => 'Gewichtung',

    'Class:CloudNetworkLoadBalancerRuleTarget/UniquenessRule:endpoint_on_rule' => 'Diese Regel enthält diese Kombination aus Adresse und Port bereits.',
    'Class:CloudNetworkLoadBalancerRuleTarget/Check:InvalidAddress' => 'Geben Sie eine IPv4- oder IPv6-Hostadresse in kanonischer Form ein.',
    'Class:CloudNetworkLoadBalancerRuleTarget/Check:InvalidEndpoint' => 'Verwenden Sie einen Port von 1 bis 65535 und eine Gewichtung von 0 bis 256.',

    'Class:lnkCloudClassicLoadBalancerToLogicalInterface' => 'Zuordnung zum klassischen Load Balancer',
    'Class:lnkCloudClassicLoadBalancerToLogicalInterface/Attribute:load_balancer_id' => 'Klassischer Load Balancer',
    'Class:lnkCloudClassicLoadBalancerToLogicalInterface/Attribute:load_balancer_name' => 'Name des Load Balancers',
    'Class:lnkCloudClassicLoadBalancerToLogicalInterface/Attribute:logicalinterface_id' => 'Netzwerkschnittstelle',
    'Class:lnkCloudClassicLoadBalancerToLogicalInterface/Attribute:logicalinterface_name' => 'Name der Netzwerkschnittstelle',

    'Class:lnkCloudClassicLoadBalancerToLogicalInterface/UniquenessRule:no_duplicate' => 'Diese Schnittstelle ist diesem Load Balancer bereits zugeordnet.',

    // VPN gateways, connections and peers.
    'Class:CloudIpsecGateway' => 'Cloud-IPsec-Gateway',
    'Class:CloudIpsecGateway+' => 'IPsec-VPN-Gateway in einem virtuellen Rechenzentrum.',
    'Class:CloudIpsecGateway/Attribute:ike_version' => 'IKE-Version',

    'Class:CloudIpsecTunnel' => 'IPsec-Tunnel',
    'Class:CloudIpsecTunnel/Attribute:local_cidrs' => 'Lokale Verkehrsselektoren',
    'Class:CloudIpsecTunnel/Attribute:remote_cidrs' => 'Entfernte Verkehrsselektoren',

    'Class:CloudVpnConnection' => 'VPN-Verbindung',
    'Class:CloudVpnConnection/Attribute:description' => 'Beschreibung',
    'Class:CloudVpnConnection/Attribute:endpoint_host' => 'Host der Gegenstelle',
    'Class:CloudVpnConnection/Attribute:name' => 'Name',
    'Class:CloudVpnConnection/Attribute:org_id' => 'Organisation',
    'Class:CloudVpnConnection/Attribute:provider_resource_id' => 'Ressourcen-ID beim Anbieter',
    'Class:CloudVpnConnection/Attribute:remote_cidrs' => 'Entfernte Netze',
    'Class:CloudVpnConnection/Attribute:vpn_gateway_id' => 'VPN-Gateway',

    'Class:CloudVpnConnection/UniquenessRule:connection_on_gateway' => 'An diesem Gateway existiert bereits eine Verbindung mit dieser Ressourcen-ID.',
    'Class:CloudVpnConnection/Check:GatewayProtocol' => 'Wählen Sie ein Gateway mit demselben VPN-Protokoll.',

    'Class:CloudVpnGateway' => 'Cloud-VPN-Gateway',
    'Class:CloudVpnGateway+' => 'VPN-Gateway eines virtuellen Rechenzentrums.',
    'Class:CloudVpnGateway/Attribute:connections_list' => 'VPN-Verbindungen',
    'Class:CloudVpnGateway/Attribute:lan_attachments_list' => 'LAN-Anbindungen',
    'Class:CloudVpnGateway/Attribute:public_endpoint' => 'Öffentlicher Endpunkt',

    'Class:CloudVpnGateway/UniquenessRule:gateway_id_in_cloud' => 'Diese VPN-Gateway-ID ist in diesem virtuellen Rechenzentrum bereits vergeben.',

    'Class:CloudVpnGatewayInterfaceAddress' => 'WireGuard-Schnittstellenadresse',
    'Class:CloudVpnGatewayInterfaceAddress/Attribute:address' => 'IP-Adresse',
    'Class:CloudVpnGatewayInterfaceAddress/Attribute:org_id' => 'Organisation',
    'Class:CloudVpnGatewayInterfaceAddress/Attribute:vpn_gateway_id' => 'WireGuard-Gateway',

    'Class:CloudVpnGatewayInterfaceAddress/UniquenessRule:host_on_gateway' => 'Diese Hostadresse ist dieser VPN-Schnittstelle bereits zugewiesen.',

    'Class:CloudVpnGatewayLan' => 'LAN-Anbindung eines VPN-Gateways',
    'Class:CloudVpnGatewayLan+' => 'Verbindet ein VPN-Gateway mit einem LAN im selben virtuellen Rechenzentrum.',
    'Class:CloudVpnGatewayLan/Attribute:addresses_list' => 'LAN-Adressen',
    'Class:CloudVpnGatewayLan/Attribute:cloud_lan_id' => 'Cloud-LAN',
    'Class:CloudVpnGatewayLan/Attribute:org_id' => 'Organisation',
    'Class:CloudVpnGatewayLan/Attribute:vpn_gateway_id' => 'VPN-Gateway',

    'Class:CloudVpnGatewayLan/UniquenessRule:gateway_lan_pair' => 'Dieses VPN-Gateway ist bereits mit diesem LAN verbunden.',

    'Class:CloudVpnGatewayLanAddress' => 'LAN-Adresse eines VPN-Gateways',
    'Class:CloudVpnGatewayLanAddress/Attribute:address' => 'IP-Adresse',
    'Class:CloudVpnGatewayLanAddress/Attribute:attachment_id' => 'LAN-Anbindung',
    'Class:CloudVpnGatewayLanAddress/Attribute:org_id' => 'Organisation',

    'Class:CloudVpnGatewayLanAddress/UniquenessRule:host_on_attachment' => 'Diese Hostadresse ist dieser LAN-Anbindung bereits zugewiesen.',

    'Class:CloudWireGuardGateway' => 'Cloud-WireGuard-Gateway',
    'Class:CloudWireGuardGateway+' => 'WireGuard-VPN-Gateway in einem virtuellen Rechenzentrum.',
    'Class:CloudWireGuardGateway/Attribute:interface_addresses_list' => 'Schnittstellenadressen',
    'Class:CloudWireGuardGateway/Attribute:listen_port' => 'Lokaler UDP-Port',

    'Class:CloudWireGuardPeer' => 'WireGuard-Peer',
    'Class:CloudWireGuardPeer/Attribute:endpoint_port' => 'Port der Gegenstelle',
    'Class:CloudWireGuardPeer/Attribute:remote_cidrs' => 'Erlaubte IP-Netze',

    'Class:CloudWireGuardPeer/Check:EndpointPort' => 'Der Port der Gegenstelle muss zwischen 1 und 65535 liegen.',

    // Security groups and firewall rules.
    'Class:CloudFirewallRule' => 'Firewallregel',
    'CloudFirewallRule:Traffic' => 'Verkehrsfilter',
    'Class:CloudFirewallRule/Attribute:direction' => 'Richtung',
    'Class:CloudFirewallRule/Attribute:direction/Value:egress' => 'Ausgehend',
    'Class:CloudFirewallRule/Attribute:direction/Value:ingress' => 'Eingehend',
    'Class:CloudFirewallRule/Attribute:icmp_code' => 'ICMP-Code',
    'Class:CloudFirewallRule/Attribute:icmp_type' => 'ICMP-Typ',
    'Class:CloudFirewallRule/Attribute:ip_version' => 'IP-Version',
    'Class:CloudFirewallRule/Attribute:ip_version/Value:ipv4' => 'IPv4',
    'Class:CloudFirewallRule/Attribute:ip_version/Value:ipv6' => 'IPv6',
    'Class:CloudFirewallRule/Attribute:logicalinterface_id' => 'Logische Schnittstelle',
    'Class:CloudFirewallRule/Attribute:name' => 'Name',
    'Class:CloudFirewallRule/Attribute:port_range_end' => 'Letzter Port',
    'Class:CloudFirewallRule/Attribute:port_range_start' => 'Erster Port',
    'Class:CloudFirewallRule/Attribute:protocol' => 'Protokoll',
    'Class:CloudFirewallRule/Attribute:protocol/Value:ah' => 'AH',
    'Class:CloudFirewallRule/Attribute:protocol/Value:any' => 'Beliebig',
    'Class:CloudFirewallRule/Attribute:protocol/Value:esp' => 'ESP',
    'Class:CloudFirewallRule/Attribute:protocol/Value:gre' => 'GRE',
    'Class:CloudFirewallRule/Attribute:protocol/Value:icmp' => 'ICMP',
    'Class:CloudFirewallRule/Attribute:protocol/Value:icmpv6' => 'ICMPv6',
    'Class:CloudFirewallRule/Attribute:protocol/Value:tcp' => 'TCP',
    'Class:CloudFirewallRule/Attribute:protocol/Value:udp' => 'UDP',
    'Class:CloudFirewallRule/Attribute:protocol/Value:vrrp' => 'VRRP',
    'Class:CloudFirewallRule/Attribute:provider_resource_id' => 'Ressourcen-ID beim Anbieter',
    'Class:CloudFirewallRule/Attribute:security_group_id' => 'Sicherheitsgruppe',
    'Class:CloudFirewallRule/Attribute:source_ip' => 'Quell-IP oder Präfix',
    'Class:CloudFirewallRule/Attribute:source_mac' => 'Quell-MAC-Adresse',
    'Class:CloudFirewallRule/Attribute:target_ip' => 'Ziel-IP oder Präfix',

    'Class:CloudFirewallRule/UniquenessRule:rule_id_on_owner' => 'Für diese Sicherheitsgruppe oder Schnittstelle ist die Regel-ID bereits vergeben.',
    'Class:CloudFirewallRule/Check:Owner' => 'Genau eine Sicherheitsgruppe oder eine logische Schnittstelle auswählen.',

    'Class:CloudSecurityGroup' => 'Sicherheitsgruppe',
    'Class:CloudSecurityGroup/Attribute:firewall_rules_list' => 'Firewallregeln',
    'Class:CloudSecurityGroup/Attribute:logicalinterfaces_list' => 'Logische Schnittstellen',
    'Class:CloudSecurityGroup/Attribute:virtualmachines_list' => 'Virtuelle Maschinen',

    'Class:CloudSecurityGroup/UniquenessRule:group_id_in_cloud' => 'Diese Sicherheitsgruppen-ID ist in diesem virtuellen Rechenzentrum bereits vergeben.',

    'Class:lnkCloudSecurityGroupToLogicalInterface' => 'Sicherheitsgruppe / logische Schnittstelle',
    'Class:lnkCloudSecurityGroupToLogicalInterface/Attribute:logicalinterface_id' => 'Logische Schnittstelle',
    'Class:lnkCloudSecurityGroupToLogicalInterface/Attribute:logicalinterface_name' => 'Schnittstellenname',
    'Class:lnkCloudSecurityGroupToLogicalInterface/Attribute:security_group_id' => 'Sicherheitsgruppe',
    'Class:lnkCloudSecurityGroupToLogicalInterface/Attribute:security_group_name' => 'Name der Sicherheitsgruppe',

    'Class:lnkCloudSecurityGroupToLogicalInterface/UniquenessRule:no_duplicate' => 'Diese Mitgliedschaft besteht bereits.',

    'Class:lnkCloudSecurityGroupToVirtualMachine' => 'Sicherheitsgruppe / virtuelle Maschine',
    'Class:lnkCloudSecurityGroupToVirtualMachine/Attribute:security_group_id' => 'Sicherheitsgruppe',
    'Class:lnkCloudSecurityGroupToVirtualMachine/Attribute:security_group_name' => 'Name der Sicherheitsgruppe',
    'Class:lnkCloudSecurityGroupToVirtualMachine/Attribute:virtualmachine_id' => 'Virtuelle Maschine',
    'Class:lnkCloudSecurityGroupToVirtualMachine/Attribute:virtualmachine_name' => 'Name der virtuellen Maschine',

    'Class:lnkCloudSecurityGroupToVirtualMachine/UniquenessRule:no_duplicate' => 'Diese Mitgliedschaft besteht bereits.',
]);
