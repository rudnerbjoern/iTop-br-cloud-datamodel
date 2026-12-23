<?php

/**
 * English labels for managed cloud file storage.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

Dict::Add('EN US', 'English', 'English', [
    'Class:Cloud/Attribute:cloud_nas_list' => 'Cloud NAS',
    'Class:Cloud/Attribute:cloud_nas_list+' => 'NAS clusters in this virtual datacenter.',

    'Class:CloudLan/Attribute:cloud_nas_list' => 'Cloud NAS',
    'Class:CloudLan/Attribute:cloud_nas_list+' => 'NAS clusters connected to this LAN.',

    'Class:CloudNAS' => 'Cloud NAS',
    'Class:CloudNAS+' => 'Managed network-attached storage in a virtual datacenter.',
    'Class:CloudNAS/Attribute:address' => 'Service IP address',
    'Class:CloudNAS/Attribute:address+' => 'IPv4 or IPv6 address for NFS clients.',
    'Class:CloudNAS/Attribute:capacity_gib' => 'Provisioned capacity (GiB)',
    'Class:CloudNAS/Attribute:capacity_gib+' => '',
    'Class:CloudNAS/Attribute:cloud_id' => 'Virtual datacenter',
    'Class:CloudNAS/Attribute:cloud_id+' => 'Virtual datacenter in which this resource is provisioned.',
    'Class:CloudNAS/Attribute:cloud_lan_id' => 'Cloud LAN',
    'Class:CloudNAS/Attribute:cloud_lan_id+' => 'LAN to which this resource connects.',
    'Class:CloudNAS/Attribute:cloud_name' => 'Virtual datacenter name',
    'Class:CloudNAS/Attribute:cloud_name+' => 'Name inherited from the associated virtual datacenter.',
    'Class:CloudNAS/Attribute:nfs_min_version' => 'Minimum NFS version',
    'Class:CloudNAS/Attribute:nfs_min_version+' => 'Oldest NFS version supported by this service.',

    'Class:CloudNAS/UniquenessRule:cluster_id_in_cloud' => 'The provider resource ID must be unique within the virtual datacenter.',
    'Class:CloudNAS/UniquenessRule:cluster_id_in_cloud+' => 'A NAS with this provider resource ID already exists in this virtual datacenter.',
    'Class:CloudNAS/Check:LanInCloud' => 'Select a LAN in the NAS cluster’s virtual datacenter.',

    'Class:NAS/Attribute:provider_resource_id' => 'Provider resource ID',
    'Class:NAS/Attribute:provider_resource_id+' => 'ID assigned by the NAS provider.',

    'Class:NASFileSystem/Attribute:export_path' => 'Export path',
    'Class:NASFileSystem/Attribute:export_path+' => 'NFS export path for this share.',
    'Class:NASFileSystem/Attribute:provider_resource_id' => 'Provider resource ID',
    'Class:NASFileSystem/Attribute:provider_resource_id+' => 'Share ID assigned by the provider.',
    'Class:NASFileSystem/Attribute:quota_mib' => 'Quota (MiB)',
    'Class:NASFileSystem/Attribute:quota_mib+' => 'Zero means unlimited. An empty value means unknown.',
]);
