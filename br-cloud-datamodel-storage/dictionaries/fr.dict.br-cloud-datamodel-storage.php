<?php

/**
 * French labels for managed cloud file storage.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

Dict::Add('FR FR', 'French', 'Français', [
    'Class:Cloud/Attribute:cloud_nas_list' => 'NAS cloud',
    'Class:Cloud/Attribute:cloud_nas_list+' => 'Clusters NAS de ce centre de données virtuel.',

    'Class:CloudLan/Attribute:cloud_nas_list' => 'NAS cloud',
    'Class:CloudLan/Attribute:cloud_nas_list+' => 'Clusters NAS connectés à ce LAN.',

    'Class:CloudNAS' => 'NAS cloud',
    'Class:CloudNAS+' => 'Stockage réseau managé dans un centre de données virtuel.',
    'Class:CloudNAS/Attribute:address' => 'Adresse IP du service',
    'Class:CloudNAS/Attribute:address+' => 'Adresse IPv4 ou IPv6 utilisée par les clients NFS.',
    'Class:CloudNAS/Attribute:capacity_gib' => 'Capacité provisionnée (Gio)',
    'Class:CloudNAS/Attribute:capacity_gib+' => '',
    'Class:CloudNAS/Attribute:cloud_id' => 'Centre de données virtuel',
    'Class:CloudNAS/Attribute:cloud_id+' => 'Centre de données virtuel dans lequel cette ressource est provisionnée.',
    'Class:CloudNAS/Attribute:cloud_lan_id' => 'LAN du cloud',
    'Class:CloudNAS/Attribute:cloud_lan_id+' => 'LAN auquel cette ressource est connectée.',
    'Class:CloudNAS/Attribute:cloud_name' => 'Nom du centre de données virtuel',
    'Class:CloudNAS/Attribute:cloud_name+' => 'Nom repris du centre de données virtuel associé.',
    'Class:CloudNAS/Attribute:nfs_min_version' => 'Version NFS minimale',
    'Class:CloudNAS/Attribute:nfs_min_version+' => 'Version NFS la plus ancienne prise en charge par ce service.',

    'Class:CloudNAS/UniquenessRule:cluster_id_in_cloud' => 'L’identifiant de ressource du fournisseur doit être unique dans le centre de données virtuel.',
    'Class:CloudNAS/UniquenessRule:cluster_id_in_cloud+' => 'Un NAS possède déjà cet identifiant de ressource dans ce centre de données virtuel.',
    'Class:CloudNAS/Check:LanInCloud' => 'Sélectionnez un LAN du centre de données virtuel du cluster NAS.',

    'Class:NAS/Attribute:provider_resource_id' => 'Identifiant de ressource du fournisseur',
    'Class:NAS/Attribute:provider_resource_id+' => 'Identifiant attribué au NAS par son fournisseur.',

    'Class:NASFileSystem/Attribute:export_path' => 'Chemin d’export',
    'Class:NASFileSystem/Attribute:export_path+' => 'Chemin d’export NFS du partage.',
    'Class:NASFileSystem/Attribute:provider_resource_id' => 'Identifiant de ressource du fournisseur',
    'Class:NASFileSystem/Attribute:provider_resource_id+' => 'Identifiant attribué au partage par le fournisseur.',
    'Class:NASFileSystem/Attribute:quota_mib' => 'Quota (Mio)',
    'Class:NASFileSystem/Attribute:quota_mib+' => 'Zéro signifie « illimité ». Un champ vide indique un quota inconnu.',
]);
