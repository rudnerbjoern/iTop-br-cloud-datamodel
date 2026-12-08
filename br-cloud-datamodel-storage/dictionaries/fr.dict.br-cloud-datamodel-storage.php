<?php

/**
 * French labels for managed cloud file storage.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

Dict::Add('FR FR', 'French', 'Français', [
    'Class:CloudNAS' => 'NAS cloud',
    'Class:CloudNAS+' => 'Stockage réseau managé dans un centre de données virtuel.',
    'Class:CloudNAS/Attribute:cloud_id' => 'Centre de données virtuel',
    'Class:CloudNAS/Attribute:cloud_name' => 'Nom du centre de données virtuel',
    'Class:CloudNAS/Attribute:cloud_lan_id' => 'LAN cloud',
    'Class:CloudNAS/Attribute:capacity_gib' => 'Capacité provisionnée (Gio)',
    'Class:CloudNAS/Attribute:nfs_min_version' => 'Version minimale de NFS',
    'Class:CloudNAS/Attribute:address' => 'Adresse IP du service',
    'Class:CloudNAS/Attribute:address+' => 'Adresse IPv4 ou IPv6 utilisée par les clients NFS.',
    'Class:CloudNAS/UniquenessRule:cluster_id_in_cloud' => 'L’identifiant de ressource du fournisseur doit être unique dans le centre de données virtuel.',
    'Class:CloudNAS/UniquenessRule:cluster_id_in_cloud+' => 'Ce centre de données virtuel contient déjà un NAS cloud portant cet identifiant de ressource.',
    'Class:CloudNAS/Check:LanInCloud' => 'Le LAN sélectionné doit appartenir au centre de données virtuel de ce NAS cloud.',
    'Class:NAS/Attribute:provider_resource_id' => 'Identifiant de ressource du fournisseur',
    'Class:NAS/Attribute:provider_resource_id+' => 'Identifiant attribué au NAS par son fournisseur.',
    'Class:NASFileSystem/Attribute:provider_resource_id' => 'Identifiant de ressource du fournisseur',
    'Class:NASFileSystem/Attribute:provider_resource_id+' => 'Identifiant attribué au partage par son fournisseur.',
    'Class:NASFileSystem/Attribute:export_path' => 'Chemin d’export',
    'Class:NASFileSystem/Attribute:export_path+' => 'Chemin d’export NFS annoncé pour ce partage.',
    'Class:NASFileSystem/Attribute:quota_mib' => 'Quota (Mio)',
    'Class:NASFileSystem/Attribute:quota_mib+' => 'Un quota de zéro désactive la limite. Un champ vide indique que le quota est inconnu.',
    'Class:Cloud/Attribute:cloud_nas_list' => 'NAS cloud',
    'Class:Cloud/Attribute:cloud_nas_list+' => 'Clusters NAS managés dans ce centre de données virtuel.',
    'Class:CloudLan/Attribute:cloud_nas_list' => 'NAS cloud',
    'Class:CloudLan/Attribute:cloud_nas_list+' => 'Clusters NAS managés connectés à ce LAN.',
]);
