<?php

/**
 * English labels for managed cloud file storage.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

Dict::Add('EN US', 'English', 'English', [
    'Class:CloudNAS' => 'Cloud NAS',
    'Class:CloudNAS+' => 'Managed network-attached storage in a virtual datacenter.',
    'Class:CloudNAS/Attribute:cloud_id' => 'Virtual datacenter',
    'Class:CloudNAS/Attribute:cloud_name' => 'Virtual datacenter name',
    'Class:CloudNAS/Attribute:cloud_lan_id' => 'Cloud LAN',
    'Class:CloudNAS/Attribute:capacity_gib' => 'Provisioned capacity (GiB)',
    'Class:CloudNAS/Attribute:nfs_min_version' => 'Minimum NFS version',
    'Class:CloudNAS/Attribute:address' => 'Service IP address',
    'Class:CloudNAS/Attribute:address+' => 'IPv4 or IPv6 address used by NFS clients.',
    'Class:CloudNAS/UniquenessRule:cluster_id_in_cloud' => 'The provider resource ID must be unique within the virtual datacenter.',
    'Class:CloudNAS/UniquenessRule:cluster_id_in_cloud+' => 'A cloud NAS with this provider resource ID already exists in this virtual datacenter.',
    'Class:CloudNAS/Check:LanInCloud' => 'The selected LAN must belong to the virtual datacenter of this cloud NAS.',
    'Class:NAS/Attribute:provider_resource_id' => 'Provider resource ID',
    'Class:NAS/Attribute:provider_resource_id+' => 'Identifier assigned to the NAS by its provider.',
    'Class:NASFileSystem/Attribute:provider_resource_id' => 'Provider resource ID',
    'Class:NASFileSystem/Attribute:provider_resource_id+' => 'Identifier assigned to the file share by its provider.',
    'Class:NASFileSystem/Attribute:export_path' => 'Export path',
    'Class:NASFileSystem/Attribute:export_path+' => 'NFS export path reported for this share.',
    'Class:NASFileSystem/Attribute:quota_mib' => 'Quota (MiB)',
    'Class:NASFileSystem/Attribute:quota_mib+' => 'A quota of zero disables the limit. An empty value means the quota is unknown.',
    'Class:Cloud/Attribute:cloud_nas_list' => 'Cloud NAS',
    'Class:Cloud/Attribute:cloud_nas_list+' => 'Managed NAS clusters in this virtual datacenter.',
    'Class:CloudLan/Attribute:cloud_nas_list' => 'Cloud NAS',
    'Class:CloudLan/Attribute:cloud_nas_list+' => 'Managed NAS clusters connected to this LAN.',
]);
