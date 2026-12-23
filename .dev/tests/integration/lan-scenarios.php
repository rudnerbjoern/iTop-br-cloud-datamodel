<?php

/**
 * Exercise LAN identity, VM interfaces and native subnet memberships.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use DBObject;
use MetaModel;
use RuntimeException;

/**
 * Create two VDCs with matching LAN numbers and verify Cloud and non-Cloud interfaces.
 *
 * @return array{0:\Cloud,1:array{int, int},2:array<int,\LogicalInterface>,3:\VirtualMachine} Second Cloud, LAN IDs in Cloud order, interfaces keyed by LAN ID, and the VM on the non-Cloud host.
 * @throws \RuntimeException If a required fixture or installed model assertion fails.
 */
function VerifyLanInterfaces(DBObject $cloud, string $sSharedNetworkId): array
{
    $providerId = $cloud->Get('org_id');
    $secondCloud = MetaModel::NewObject('Cloud');
    $secondCloud->Set('name', 'Second VDC for LAN inventory');
    $secondCloud->Set('org_id', $providerId);
    $secondCloud->DBInsert();
    $sameNumberLanIds = [];
    foreach ([$cloud, $secondCloud] as $parent) {
        $lan = MetaModel::NewObject('CloudLan');
        $lan->Set('cloud_id', $parent->GetKey());
        $lan->Set('org_id', $parent->Get('org_id'));
        $lan->Set('provider_resource_id', $sSharedNetworkId);
        $lan->Set('name', 'Shared LAN name');
        $lan->Set('public', $parent === $secondCloud);
        $lan->DBInsert();
        $sameNumberLanIds[] = (int) $lan->GetKey();
        $parent->Reload();
        if ($parent->Get('cloud_network_resources_list')->GetColumnAsArray('finalclass') !== [$lan->GetKey() => 'CloudLan']) {
            throw new RuntimeException('The initial network resource list must contain exactly the LAN belonging to its Cloud.');
        }
        $lan->Reload();
        if ((bool) $lan->Get('public') !== ($parent === $secondCloud)) {
            throw new RuntimeException('The LAN public flag did not survive the database round trip.');
        }
        if ($lan->Get('status') !== 'implementation' || $lan->IsObsolete()) {
            throw new RuntimeException('A manually created LAN must start in implementation.');
        }
    }
    $farm = MetaModel::NewObject('Farm');
    $farm->Set('name', 'Non-cloud fixture host');
    $farm->Set('org_id', $providerId);
    $farm->DBInsert();
    $lanInterfaces = [];
    $selector = MetaModel::GetAttributeDef('LogicalInterface', 'cloud_lan_id');
    foreach ([[$cloud, [$sameNumberLanIds[0]]], [$secondCloud, [$sameNumberLanIds[1]]], [$farm, []]] as [$host, $expected]) {
        $vm = MetaModel::NewObject('VirtualMachine');
        $vm->Set('name', 'Interface VM on '.$host->Get('name'));
        $vm->Set('org_id', $providerId);
        $vm->Set('virtualhost_id', $host->GetKey());
        $vm->DBInsert();
        $nic = MetaModel::NewObject('LogicalInterface');
        $nic->Set('name', 'Interface on '.$vm->GetName());
        $nic->Set('virtualmachine_id', $vm->GetKey());
        $choices = $selector->GetAllowedValuesAsObjectSet(['this' => $nic])->GetColumnAsArray('id');
        if (array_map('intval', array_values($choices)) !== $expected) {
            throw new RuntimeException('An interface LAN selector must follow its VM to exactly its owning Cloud.');
        }
        if ($expected !== []) {
            $nic->Set('cloud_lan_id', $expected[0]);
            $lanInterfaces[$expected[0]] = $nic;
        }
        $nic->DBInsert();
    }
    if (!in_array($nic->Get('cloud_lan_id'), [0, '0', null], true) || (string) $nic->Get('provider_resource_id') !== '') {
        throw new RuntimeException('A manual interface on a non-Cloud host must be able to leave Cloud fields empty.');
    }
    $duplicate = MetaModel::NewObject('CloudLan');
    $duplicate->Set('name', 'Different display name');
    $duplicate->Set('org_id', $providerId);
    $duplicate->Set('provider_resource_id', $sSharedNetworkId);
    $duplicate->Set('cloud_id', $cloud->GetKey());
    if ($duplicate->CheckToWrite()[0]) {
        throw new RuntimeException('The same LAN ID cannot be reused in the same Cloud.');
    }
    echo "VDC-scoped LAN identity, visibility and reverse relation passed.\n";
    // A VM impacts each of its own interfaces. The reverse graph resolves the same parent.
    AssertDirectImpact($vm, $nic);
    $upstream = MetaModel::GetRelatedObjectsUp('impacts', [$nic], 1)->GetObjectsByClass();

    if (!empty($upstream['CloudLan'])) {
        throw new RuntimeException('An interface without a LAN must have no upstream Cloud LAN.');
    }
    foreach ($lanInterfaces as $lanId => $interface) {
        $network = MetaModel::GetObject('CloudLan', $lanId);
        AssertDirectImpact($network, $interface);
    }
    return [$secondCloud, $sameNumberLanIds, $lanInterfaces, $vm];
}

/**
 * Check both ends of a TeemIP subnet membership through its creation and removal.
 * @param array{int, int} $aSameNumberLanIds
 * @param non-empty-list<\IPSubnet> $aSubnets
 * @throws \RuntimeException If a required fixture or installed model assertion fails.
 */
function VerifyLanSubnets(array $aSameNumberLanIds, array $aSubnets): void
{
    // Check the forward and reverse associations for both address families and two LANs that share their local ID.
    foreach ($aSameNumberLanIds as $lanId) {
        $network = MetaModel::GetObject('CloudLan', $lanId);
        foreach ($aSubnets as $subnet) {
            $pair = MetaModel::NewObject('lnkCloudLanToIPSubnet');
            $pair->Set('cloudlan_id', $lanId);
            $pair->Set('ipsubnet_id', $subnet->GetKey());
            $pair->DBInsert();
        }
        $network->Reload();
        $members = LinkedIds($network, 'ip_subnets_list', 'ipsubnet_id');
        $down = MetaModel::GetRelatedObjectsDown('impacts', [$network], 1)->GetObjectsByClass();
        if (count($members) !== count($aSubnets)) {
            throw new RuntimeException('The LAN must retain each linked IP subnet.');
        }
        foreach ($aSubnets as $subnet) {
            $nodes = $down[get_class($subnet)] ?? [];
            if (!in_array((string) $subnet->GetKey(), $members, true) || count($nodes) !== 1 || (string) $nodes[0]->GetKey() !== (string) $subnet->GetKey()) {
                throw new RuntimeException('The LAN tab and impact graph must include each subnet.');
            }
        }
    }
    foreach ($aSubnets as $subnet) {
        $subnet->Reload();
        $lanIds = $subnet->Get('cloud_lans_list')->GetColumnAsArray('cloudlan_id', false);
        $up = MetaModel::GetRelatedObjectsUp('impacts', [$subnet], 1)->GetObjectsByClass()['CloudLan'] ?? [];
        $parentIds = array_map(
            /**
             * Read the key of a Cloud LAN in the subnet's upstream impacts graph.
             *
             * @param DBObject $parent LAN linked to the subnet.
             * @return int|string Persistent LAN key as returned by iTop.
             */
            static fn ($parent) => $parent->GetKey(),
            $up
        );
        if (
            count($lanIds) !== 2 || count($parentIds) !== 2 || array_diff($aSameNumberLanIds, $lanIds)
            || array_diff($aSameNumberLanIds, $parentIds)
        ) {
            throw new RuntimeException('Both linked LANs must appear in the subnet tab and its upstream graph.');
        }
    }
    $duplicate = MetaModel::NewObject('lnkCloudLanToIPSubnet');
    $duplicate->Set('cloudlan_id', $pair->Get('cloudlan_id'));
    $duplicate->Set('ipsubnet_id', $pair->Get('ipsubnet_id'));
    if ($duplicate->CheckToWrite()[0]) {
        throw new RuntimeException('The LAN and subnet must form a unique pair.');
    }
    $pair->DBDelete();
    $subnet->Reload();
    $network->Reload();
    if ($subnet->Get('cloud_lans_list')->Count() !== 1 || $network->Get('ip_subnets_list')->Count() !== count($aSubnets) - 1) {
        throw new RuntimeException('Unlinking must preserve both endpoints and their other memberships.');
    }
    echo "Cloud LAN and subnet tabs, membership identity and impact relationships passed.\n";
}
