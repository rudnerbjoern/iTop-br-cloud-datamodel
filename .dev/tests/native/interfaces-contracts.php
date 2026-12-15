<?php

/**
 * Verify VM hostnames, interface identity and LAN placement on VM and NIC forms.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use RuntimeException;
use SimpleXMLElement;

/** Verify VM hostnames, interface identity and LAN placement on VM and NIC forms. */
function VerifyInterfaceXml(SimpleXMLElement $base, SimpleXMLElement $model): void
{
    $cloudLan = $base->xpath("classes/class[@id='CloudLan']")[0];
    $vm = $base->xpath("classes/class[@id='VirtualMachine']")[0];
    $hostname = $vm->xpath("fields/field[@id='hostname' and sql='hostname' and is_null_allowed='true']")[0] ?? null;
    if (
        $hostname === null || (string) $hostname->attributes('xsi', true)->type !== 'AttributeString'
        || !$vm->xpath("presentation/details//item[@id='fieldset:Server:baseinfo']//item[@id='hostname']")
        || !$vm->xpath("presentation/search/items/item[@id='hostname']")
    ) {
        throw new RuntimeException('VMs must expose an optional, searchable hostname in their general information.');
    }
    $resourceId = $vm->xpath("fields/field[@id='provider_resource_id' and sql='provider_resource_id' and is_null_allowed='true']")[0] ?? null;
    if (
        $resourceId === null || (string) $resourceId->attributes('xsi', true)->type !== 'AttributeString'
        || !$vm->xpath("presentation/details//item[@id='fieldset:Cloud:Provider']//item[@id='provider_resource_id']")
    ) {
        throw new RuntimeException('VMs must expose an optional provider resource ID in the neutral provider section.');
    }
    $nic = $base->xpath("classes/class[@id='LogicalInterface']")[0];
    if (
        !$nic->xpath("fields/field[@id='provider_resource_id' and is_null_allowed='true']")
        || !$nic->xpath("fields/field[@id='cloud_lan_id' and target_class='CloudLan' and is_null_allowed='true']")
        || !$cloudLan->xpath("fields/field[@id='logical_interfaces_list' and linked_class='LogicalInterface' and ext_key_to_me='cloud_lan_id']")
        || !$cloudLan->xpath("presentation/details/items/item[@id='logical_interfaces_list']")
    ) {
        throw new RuntimeException('Unexpected Cloud NIC placement.');
    }
    foreach ([$base, $model] as $variant) {
        $form = $variant->xpath("classes/class[@id='LogicalInterface']/presentation/details")[0];
        $group = $variant === $base ? 'ConfigMgmt:otherinfo' : 'Class:IPInterface:l2info';
        $lan = $form->xpath("items/item[@id='col:col2']/items/item[@id='fieldset:$group']/items/item[@id='cloud_lan_id']");
        $fieldset = $form->xpath("items/item[@id='col:col2']/items/item[@id='fieldset:$group']")[0] ?? null;
        if (
            (string) ($fieldset['_delta'] ?? '') !== 'if_exists'
            || count($lan) !== 1 || count($form->xpath(".//item[@id='cloud_lan_id']")) !== 1
        ) {
            throw new RuntimeException('Cloud LAN must appear once in the right column of the NIC details.');
        }
        if (!$form->xpath(".//item[@id='provider_resource_id']")) {
            throw new RuntimeException('Missing provider resource ID on the interface.');
        }
    }
}
