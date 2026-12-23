<?php

/**
 * Exercise provider identity and TeemIP allocation ownership.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use MetaModel;
use RuntimeException;

/**
 * Create the Cloud and IP fixtures and check assignment, selection and unlinking.
 *
 * @return array{0:\Cloud,1:list<\IPSubnet>,2:array<string,int|string>} Cloud, linked subnets and address IDs keyed by literal.
 * @throws \RuntimeException If a required fixture or installed model assertion fails.
 */
function VerifyCloudInventory(bool $bHasBridge, bool $bHasIpv6): array
{
    $provider = MetaModel::NewObject('Organization');
    $provider->Set('name', 'Example cloud provider');
    $provider->DBInsert();
    $providerId = $provider->GetKey();
    $details = MetaModel::FlattenZList(MetaModel::GetZListItems('Cloud', 'details'));
    $networkTabs = array_filter(
        $details,
        /**
         * Select Cloud detail tabs that link to CloudNetworkResource or one of its subclasses.
         *
         * @param string $code Cloud attribute code from the flattened details presentation.
         * @return bool True when the attribute is a linked set targeting the network resource hierarchy.
         */
        static function (string $code): bool {
            $field = MetaModel::GetAttributeDef('Cloud', $code);
            return $field instanceof \AttributeLinkedSet && is_a($field->GetLinkedClass(), 'CloudNetworkResource', true);
        }
    );
    if (
        array_values($networkTabs) !== ['cloud_network_resources_list']
        || array_values(MetaModel::GetZListItems('CloudNetworkResource', 'list')) !== ['finalclass']
        || !in_array('provider_resource_id', $details, true)
        || in_array('ip_objects_list', $details, true) !== $bHasBridge
        || MetaModel::IsValidAttCode('Cloud', 'ip_objects_list') !== $bHasBridge
        || MetaModel::IsValidClass('lnkCloudToIPObject') !== $bHasBridge
    ) {
        throw new RuntimeException('The compiled Cloud fields and details form must match the installed modules.');
    }
    if (
        MetaModel::IsValidClass('lnkCloudLanToIPSubnet') !== $bHasBridge
        || MetaModel::IsValidAttCode('CloudLan', 'ip_subnets_list') !== $bHasBridge
        || in_array('ip_subnets_list', MetaModel::FlattenZList(MetaModel::GetZListItems('CloudLan', 'details')), true) !== $bHasBridge
    ) {
        throw new RuntimeException('The LAN subnet tab and its membership class must follow bridge installation.');
    }
    $cloud = MetaModel::NewObject('Cloud');
    $cloud->Set('name', 'Inventory test VDC');
    $cloud->Set('org_id', $providerId);
    $cloud->DBInsert();
    $cloud->Reload();
    if ((string) $cloud->Get('provider_resource_id') !== '') {
        throw new RuntimeException('A new Cloud must keep an empty provider resource ID by default.');
    }

    $uuid = '6d947532-5782-48f4-a69a-e8858ce91871';
    $cloud->Set('provider_resource_id', $uuid);
    $cloud->DBUpdate();
    $cloud->Reload();
    if ($cloud->Get('provider_resource_id') !== $uuid) {
        throw new RuntimeException('Cloud provider resource ID did not survive the database round trip.');
    }
    $subnets = [];
    $hostIds = [];
    if ($bHasBridge) {
        if ($cloud->Get('ip_objects_list')->Count() !== 0) {
            throw new RuntimeException('A new Cloud must start with an empty IP object list.');
        }
        $families = ['IPv4' => ['192.0.2.0', '192.0.2.255', '255.255.255.128']];
        if ($bHasIpv6) {
            $families['IPv6'] = ['2001:db8:abcd:1200::', '2001:db8:abcd:12ff:ffff:ffff:ffff:ffff', 64];
        }
        $links = [];
        foreach ($families as $family => [$start, $end, $mask]) {
            $block = MetaModel::NewObject($family.'Block');
            $block->Set('org_id', $providerId);
            $block->Set('name', "Test $family block");
            $block->Set('firstip', $start);
            $block->Set('lastip', $end);
            $block->DBInsert();
            $subnet = MetaModel::NewObject($family.'Subnet');
            $subnet->Set('org_id', $providerId);
            $subnet->Set('name', "Test $family subnet");
            $subnet->Set('block_id', $block->GetKey());
            $subnet->Set('ip', $start);
            $subnet->Set('mask', $mask);
            $subnet->DBInsert();
            $subnets[] = $subnet;
            if (!in_array('cloud_lans_list', MetaModel::FlattenZList(MetaModel::GetZListItems(get_class($subnet), 'details')), true)) {
                throw new RuntimeException("The $family subnet details must expose its Cloud LANs.");
            }
            $hosts = $family === 'IPv4' ? ['192.0.2.10', '192.0.2.11', '192.0.2.12'] : ['2001:db8:abcd:1200::11'];
            foreach ($hosts as $host) {
                $address = MetaModel::NewObject($family.'Address');
                $address->Set('org_id', $providerId);
                $address->Set('subnet_id', $subnet->GetKey());
                $address->Set('ip', $host);
                $address->DBInsert();
                $hostIds[$host] = $address->GetKey();
            }
            foreach ([$block, $subnet] as $target) {
                $link = MetaModel::NewObject('lnkCloudToIPObject');
                $link->Set('cloud_id', $cloud->GetKey());
                $link->Set('ipobject_id', $target->GetKey());
                $link->DBInsert();
                $links[$target->GetKey()] = $link;
            }
        }
        $allowed = MetaModel::GetAllowedValuesAsObjectSet('lnkCloudToIPObject', 'ipobject_id');
        $candidates = $allowed->GetColumnAsArray('finalclass');
        if (array_diff_key($links, $candidates) || array_intersect_key($candidates, array_flip($hostIds))) {
            throw new RuntimeException('The IP object selector must offer blocks and subnets and exclude individual addresses.');
        }
        foreach ($candidates as $class) {
            if (!is_subclass_of($class, 'IPBlock') && !is_subclass_of($class, 'IPSubnet')) {
                throw new RuntimeException("Unexpected class in the IP object selector: $class");
            }
        }
        $cloud->Reload();
        $set = $cloud->Get('ip_objects_list');
        $ids = $set->GetColumnAsArray('ipobject_id', false);
        if (count($ids) !== count($links) || array_diff(array_keys($links), $ids)) {
            throw new RuntimeException('The Cloud list must retain every linked block and subnet.');
        }
        $first = reset($links);
        $duplicate = MetaModel::NewObject('lnkCloudToIPObject');
        $duplicate->Set('cloud_id', $cloud->GetKey());
        $duplicate->Set('ipobject_id', $first->Get('ipobject_id'));
        if ($duplicate->CheckToWrite()[0]) {
            throw new RuntimeException('A Cloud cannot have the same IP object twice.');
        }
        $first->DBDelete();
        $cloud->Reload();
        if (
            $cloud->Get('ip_objects_list')->Count() !== count($links) - 1
            || MetaModel::GetObject('IPObject', array_key_first($links), false) === null
        ) {
            throw new RuntimeException('Unlinking must preserve the IP object and the remaining links.');
        }
    }
    echo "Cloud inventory and optional IP block and subnet relations passed.\n";
    return [$cloud, $subnets, $hostIds];
}
