<?php

/**
 * German labels for managed cloud file storage.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

Dict::Add('DE DE', 'German', 'Deutsch', [
    'Class:Cloud/Attribute:cloud_nas_list' => 'Cloud-NAS',
    'Class:Cloud/Attribute:cloud_nas_list+' => 'NAS-Cluster in diesem virtuellen Rechenzentrum.',

    'Class:CloudLan/Attribute:cloud_nas_list' => 'Cloud-NAS',
    'Class:CloudLan/Attribute:cloud_nas_list+' => 'Mit diesem LAN verbundene NAS-Cluster.',

    'Class:CloudNAS' => 'Cloud-NAS',
    'Class:CloudNAS+' => 'Verwalteter Netzwerkspeicher in einem virtuellen Rechenzentrum.',
    'Class:CloudNAS/Attribute:address' => 'IP-Adresse des Dienstes',
    'Class:CloudNAS/Attribute:address+' => 'IPv4- oder IPv6-Adresse für NFS-Clients.',
    'Class:CloudNAS/Attribute:capacity_gib' => 'Bereitgestellte Kapazität (GiB)',
    'Class:CloudNAS/Attribute:capacity_gib+' => '',
    'Class:CloudNAS/Attribute:cloud_id' => 'Virtuelles Rechenzentrum',
    'Class:CloudNAS/Attribute:cloud_id+' => 'Virtuelles Rechenzentrum, in dem diese Ressource bereitgestellt wird.',
    'Class:CloudNAS/Attribute:cloud_lan_id' => 'Cloud-LAN',
    'Class:CloudNAS/Attribute:cloud_lan_id+' => 'LAN, an das diese Ressource angebunden ist.',
    'Class:CloudNAS/Attribute:cloud_name' => 'Name des virtuellen Rechenzentrums',
    'Class:CloudNAS/Attribute:cloud_name+' => 'Name aus dem zugeordneten virtuellen Rechenzentrum.',
    'Class:CloudNAS/Attribute:nfs_min_version' => 'NFS-Mindestversion',
    'Class:CloudNAS/Attribute:nfs_min_version+' => 'Älteste NFS-Version, die dieser Dienst unterstützt.',

    'Class:CloudNAS/UniquenessRule:cluster_id_in_cloud' => 'Die Ressourcen-ID beim Anbieter muss im virtuellen Rechenzentrum eindeutig sein.',
    'Class:CloudNAS/UniquenessRule:cluster_id_in_cloud+' => 'In diesem virtuellen Rechenzentrum gibt es bereits ein NAS mit dieser Ressourcen-ID beim Anbieter.',
    'Class:CloudNAS/Check:LanInCloud' => 'Wählen Sie ein LAN im virtuellen Rechenzentrum des NAS-Clusters.',

    'Class:NAS/Attribute:provider_resource_id' => 'Ressourcen-ID beim Anbieter',
    'Class:NAS/Attribute:provider_resource_id+' => 'Vom Anbieter vergebene NAS-ID.',

    'Class:NASFileSystem/Attribute:export_path' => 'Exportpfad',
    'Class:NASFileSystem/Attribute:export_path+' => 'NFS-Exportpfad der Freigabe.',
    'Class:NASFileSystem/Attribute:provider_resource_id' => 'Ressourcen-ID beim Anbieter',
    'Class:NASFileSystem/Attribute:provider_resource_id+' => 'Vom Anbieter vergebene Freigabe-ID.',
    'Class:NASFileSystem/Attribute:quota_mib' => 'Kontingent (MiB)',
    'Class:NASFileSystem/Attribute:quota_mib+' => '0 bedeutet unbegrenzt. Bei leerem Feld ist das Kontingent unbekannt.',
]);
