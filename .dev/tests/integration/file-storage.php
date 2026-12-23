<?php

/**
 * Exercise native NAS behavior and scoped cloud file systems.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use DBObject;
use MetaModel;
use RuntimeException;

/** Verify cloud storage capacity, independent share identity and inherited retirement. */
/**
 * @param array{int, int} $aSameNumberLanIds
 * @throws \RuntimeException If a required fixture or installed model assertion fails.
 */
function VerifyFileStorage(
    DBObject $cloud,
    DBObject $secondCloud,
    array $aSameNumberLanIds,
    bool $bHasStorageBridge,
    FixtureAddresses $addresses
): void {
    $providerId = $cloud->Get('org_id');
    $endpoint = $bHasStorageBridge ? 'ipaddress_id' : 'address';
    if (MetaModel::IsValidAttCode('CloudNAS', $bHasStorageBridge ? 'address' : 'ipaddress_id')) {
        throw new RuntimeException('A managed NAS must expose one service address representation.');
    }
    foreach (['details', 'list', 'standard_search'] as $view) {
        $fields = MetaModel::FlattenZList(MetaModel::GetZListItems('CloudNAS', $view));
        if (
            array_diff(['cloud_id', 'cloud_lan_id', 'capacity_gib', $endpoint], $fields)
            || array_intersect(['rack_id', 'serialnumber', 'managementip', 'managementip_id'], $fields)
        ) {
            throw new RuntimeException("Unexpected network or physical inventory fields in CloudNAS $view.");
        }
    }

    $ordinaryNas = MetaModel::NewObject('NAS');
    $ordinaryNas->Set('name', 'Ordinary NAS');
    $ordinaryNas->Set('org_id', $providerId);
    $ordinaryNas->DBInsert();
    $ordinaryShare = MetaModel::NewObject('NASFileSystem');
    $ordinaryShare->Set('nas_id', $ordinaryNas->GetKey());
    $ordinaryShare->Set('name', 'Ordinary file system');
    $ordinaryShare->DBInsert();
    foreach ([$ordinaryNas, $ordinaryShare] as $object) {
        $object->Reload();
        if ((string) $object->Get('provider_resource_id') !== '') {
            throw new RuntimeException('A manually maintained storage object must work without a provider ID.');
        }
    }

    $clusterIds = ['efd99dfa-80d4-44bd-aaab-d9aa4aa479b0', 'b95e0715-d1c4-48b0-8d85-8fd51678d68b'];
    $shareIds = ['eea1828b-25aa-478a-9c4a-72829f1a2fcc', 'deaeed8e-cb83-4199-ac61-c0d100e726b1'];
    $clusters = [];
    $shares = [];
    foreach ([$cloud, $secondCloud] as $i => $owner) {
        $cluster = MetaModel::NewObject('CloudNAS');
        $cluster->Set('name', "File storage $i");
        $cluster->Set('org_id', $providerId);
        $cluster->Set('provider_resource_id', $clusterIds[$i]);
        $cluster->Set('cloud_id', $owner->GetKey());
        $cluster->Set('cloud_lan_id', $aSameNumberLanIds[$i]);
        $cluster->Set('status', 'production');
        $host = $i === 0 ? '192.0.2.10' : $addresses->sSecondHost;
        $value = $addresses->Value($host);
        $cluster->Set($endpoint, $value);
        $capacityGiB = $i === 0 ? 2048 : 4096;
        $cluster->Set('capacity_gib', $capacityGiB);
        $cluster->Set('nfs_min_version', '4.1');
        [$valid, $issues] = $cluster->CheckToWrite();
        if (!$valid) {
            throw new RuntimeException('Cannot persist the managed NAS fixture: '.implode(', ', $issues));
        }
        $cluster->DBInsert();
        $cluster->Reload();
        if ((string) $cluster->Get($endpoint) !== (string) $value || (int) $cluster->Get('capacity_gib') !== $capacityGiB) {
            throw new RuntimeException('Service address and capacity in GiB must survive a cluster reload.');
        }
        $clusters[] = $cluster;
        foreach ([$owner, MetaModel::GetObject('CloudLan', $aSameNumberLanIds[$i])] as $parent) {
            $parent->Reload();
            if ($parent->Get('cloud_nas_list')->GetColumnAsArray('provider_resource_id', false) !== [$clusterIds[$i]]) {
                throw new RuntimeException('Cloud and LAN must list exactly their own managed NAS.');
            }
        }

        $share = MetaModel::NewObject('NASFileSystem');
        $share->Set('name', 'orders-archive');
        $share->Set('nas_id', $cluster->GetKey());
        $share->Set('provider_resource_id', $shareIds[$i]);
        $share->Set('export_path', "/exports/$i/orders-archive");
        if ($i === 1) {
            $share->Set('quota_mib', 0);
        }
        $share->DBInsert();
        $share->Reload();
        $quota = $share->Get('quota_mib');
        if (($i === 0 && $quota !== null) || ($i === 1 && (string) $quota !== '0')) {
            throw new RuntimeException('An omitted share quota must remain distinct from an explicitly disabled quota.');
        }
        $cluster->Reload();
        if ($cluster->Get('nasfilesystem_list')->GetColumnAsArray('provider_resource_id', false) !== [$shareIds[$i]]) {
            throw new RuntimeException('The native file system list must show only the shares on this cluster.');
        }
        $shares[] = $share;
    }
    $clusters[0]->Set('cloud_lan_id', $aSameNumberLanIds[1]);
    if ($clusters[0]->CheckToWrite()[0]) {
        throw new RuntimeException('A managed NAS must reject a LAN in a different Cloud.');
    }
    $clusters[0]->Set('cloud_lan_id', $aSameNumberLanIds[0]);

    $shareKey = $shares[0]->GetKey();
    $shares[0]->Set('name', 'renamed-archive');
    $shares[0]->DBUpdate();
    foreach ($shares as $i => $share) {
        $share->Reload();
        if (
            $share->Get('provider_resource_id') !== $shareIds[$i] || (string) $share->Get('nas_id') !== (string) $clusters[$i]->GetKey()
            || $share->Get('name') !== ($i === 0 ? 'renamed-archive' : 'orders-archive')
        ) {
            throw new RuntimeException('Renaming a share must preserve both identities and their separate owners.');
        }
    }
    if ($shares[0]->GetKey() !== $shareKey) {
        throw new RuntimeException('A managed share must retain its key on rename.');
    }
    foreach (['obsolete', 'production'] as $status) {
        $clusters[0]->Set('status', $status);
        $clusters[0]->DBUpdate();
        foreach ($shares as $i => $share) {
            $share->Reload();
            if ((bool) $share->IsObsolete() !== ($i === 0 && $status === 'obsolete')) {
                throw new RuntimeException('A share must inherit obsolescence only from its own NAS.');
            }
        }
    }
    echo "Managed NAS inventory, addresses, share identity and inherited lifecycle passed.\n";
}
