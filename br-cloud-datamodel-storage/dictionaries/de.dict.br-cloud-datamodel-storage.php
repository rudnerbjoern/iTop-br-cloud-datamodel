<?php

/**
 * German labels for managed cloud file storage.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

Dict::Add('DE DE', 'German', 'Deutsch', [
    'Class:CloudNAS' => 'Cloud-NAS',
    'Class:CloudNAS+' => 'Verwalteter Netzwerkspeicher in einem virtuellen Rechenzentrum.',
    'Class:CloudNAS/Attribute:cloud_id' => 'Virtuelles Rechenzentrum',
    'Class:CloudNAS/Attribute:cloud_name' => 'Name des virtuellen Rechenzentrums',
    'Class:CloudNAS/Attribute:cloud_lan_id' => 'Cloud-LAN',
    'Class:CloudNAS/Attribute:capacity_gib' => 'Bereitgestellte Kapazität (GiB)',
    'Class:CloudNAS/Attribute:nfs_min_version' => 'Mindestversion von NFS',
    'Class:CloudNAS/Attribute:address' => 'IP-Adresse des Dienstes',
    'Class:CloudNAS/Attribute:address+' => 'IPv4- oder IPv6-Adresse für NFS-Clients.',
    'Class:CloudNAS/UniquenessRule:cluster_id_in_cloud' => 'Die Ressourcen-ID des Anbieters muss innerhalb des virtuellen Rechenzentrums eindeutig sein.',
    'Class:CloudNAS/UniquenessRule:cluster_id_in_cloud+' => 'In diesem virtuellen Rechenzentrum gibt es bereits ein Cloud-NAS mit dieser Ressourcen-ID des Anbieters.',
    'Class:CloudNAS/Check:LanInCloud' => 'Das gewählte LAN muss zum virtuellen Rechenzentrum dieses Cloud-NAS gehören.',
    'Class:NAS/Attribute:provider_resource_id' => 'Ressourcen-ID des Anbieters',
    'Class:NAS/Attribute:provider_resource_id+' => 'Vom Anbieter zugewiesene Kennung des NAS.',
    'Class:NASFileSystem/Attribute:provider_resource_id' => 'Ressourcen-ID des Anbieters',
    'Class:NASFileSystem/Attribute:provider_resource_id+' => 'Vom Anbieter zugewiesene Kennung der Dateifreigabe.',
    'Class:NASFileSystem/Attribute:export_path' => 'Exportpfad',
    'Class:NASFileSystem/Attribute:export_path+' => 'Für diese Freigabe gemeldeter NFS-Exportpfad.',
    'Class:NASFileSystem/Attribute:quota_mib' => 'Kontingent (MiB)',
    'Class:NASFileSystem/Attribute:quota_mib+' => 'Null deaktiviert das Kontingent. Ein leeres Feld bedeutet, dass das Kontingent unbekannt ist.',
    'Class:Cloud/Attribute:cloud_nas_list' => 'Cloud-NAS',
    'Class:Cloud/Attribute:cloud_nas_list+' => 'Verwaltete NAS-Cluster in diesem virtuellen Rechenzentrum.',
    'Class:CloudLan/Attribute:cloud_nas_list' => 'Cloud-NAS',
    'Class:CloudLan/Attribute:cloud_nas_list+' => 'Mit diesem LAN verbundene verwaltete NAS-Cluster.',
]);
