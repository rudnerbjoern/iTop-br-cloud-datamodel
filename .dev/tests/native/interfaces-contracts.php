<?php

/**
 * Verify VM hostnames, interface identity and LAN placement on VM and NIC forms.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use PHPUnit\Framework\Assert;
use SimpleXMLElement;

/**
 * Verify VM hostnames, interface identity and LAN placement on VM and NIC forms.
 *
 * @throws \PHPUnit\Framework\Exception If the test cannot verify the expected result.
 */
function VerifyInterfaceXml(SimpleXMLElement $base, SimpleXMLElement $model): void
{
    $cloudLan = Nodes($base, "classes/class[@id='CloudLan']")[0];
    $vm = Nodes($base, "classes/class[@id='VirtualMachine']")[0];
    $hostname = Nodes($vm, "fields/field[@id='hostname' and sql='hostname' and is_null_allowed='true']")[0] ?? null;
    if (
        $hostname === null || (string) $hostname->attributes('xsi', true)->type !== 'AttributeString'
        || !Nodes($vm, "presentation/details//item[@id='fieldset:Server:baseinfo']//item[@id='hostname']")
        || !Nodes($vm, "presentation/search/items/item[@id='hostname']")
    ) {
        Assert::fail('VMs must expose an optional, searchable hostname in their general information.');
    }
    $resourceId = Nodes($vm, "fields/field[@id='provider_resource_id' and sql='provider_resource_id' and is_null_allowed='true']")[0] ?? null;
    if (
        $resourceId === null || (string) $resourceId->attributes('xsi', true)->type !== 'AttributeString'
        || !Nodes($vm, "presentation/details//item[@id='fieldset:Cloud:Provider']//item[@id='provider_resource_id']")
    ) {
        Assert::fail('VMs must expose an optional provider resource ID in the neutral provider section.');
    }
    $nic = Nodes($base, "classes/class[@id='LogicalInterface']")[0];
    if (
        !Nodes($nic, "fields/field[@id='provider_resource_id' and is_null_allowed='true']")
        || !Nodes($nic, "fields/field[@id='cloud_lan_id' and target_class='CloudLan' and is_null_allowed='true']")
        || !Nodes($cloudLan, "fields/field[@id='logical_interfaces_list' and linked_class='LogicalInterface' and ext_key_to_me='cloud_lan_id']")
        || !Nodes($cloudLan, "presentation/details/items/item[@id='logical_interfaces_list']")
    ) {
        Assert::fail('Unexpected Cloud NIC placement.');
    }
    foreach ([$base, $model] as $variant) {
        $form = Nodes($variant, "classes/class[@id='LogicalInterface']/presentation/details")[0];
        $group = $variant === $base ? 'ConfigMgmt:otherinfo' : 'Class:IPInterface:l2info';
        $lan = Nodes($form, "items/item[@id='col:col2']/items/item[@id='fieldset:$group']/items/item[@id='cloud_lan_id']");
        $fieldset = Nodes($form, "items/item[@id='col:col2']/items/item[@id='fieldset:$group']")[0] ?? null;
        if (
            (string) ($fieldset['_delta'] ?? '') !== 'if_exists'
            || count($lan) !== 1 || count(Nodes($form, ".//item[@id='cloud_lan_id']")) !== 1
        ) {
            Assert::fail('Cloud LAN must appear once in the right column of the NIC details.');
        }
        if (!Nodes($form, ".//item[@id='provider_resource_id']")) {
            Assert::fail('Missing provider resource ID on the interface.');
        }
    }
}
