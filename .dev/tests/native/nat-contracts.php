<?php

/**
 * Verify NAT identity, translation rules and address assignments on Bare and Bridge.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use PHPUnit\Framework\Assert;
use SimpleXMLElement;

/**
 * Verify NAT identity, translation rules and address assignments on Bare and Bridge.
 *
 * @throws \PHPUnit\Framework\Exception If the test cannot verify the expected result.
 */
function VerifyNatXml(SimpleXMLElement $base, SimpleXMLElement $model): void
{
    $gateway = Nodes($base, "classes/class[@id='CloudNatGateway' and parent='CloudNetworkResource']")[0] ?? null;
    AssertIdentity($gateway, ['cloud_id', 'provider_resource_id']);
    $ruleClass = Nodes($base, "classes/class[@id='CloudNatGatewayRule']")[0];
    foreach (['destination_port_start', 'destination_port_end'] as $code) {
        $field = Nodes($ruleClass, "fields/field[@id='$code']")[0];
        if (
            (string) $field->attributes('xsi', true)->type !== 'AttributeInteger'
            || (string) $field->is_null_allowed !== 'true' || isset($field->default_value)
        ) {
            Assert::fail("NAT port bound $code must be a nullable integer without a default.");
        }
    }
    $ruleForm = $ruleClass->presentation->details;
    foreach (
        [
        ['col:col1', 'ConfigMgmt:baseinfo', ['name', 'org_id', 'nat_gateway_id']],
        ['col:col1', 'Cloud:Provider', ['provider_resource_id']],
        ['col:col2', 'CloudNatGatewayRule:TrafficMatch', ['protocol', 'source_cidr', 'destination_cidr', 'destination_port_start', 'destination_port_end']],
        ['col:col2', 'CloudNatGatewayRule:Translation', ['rule_type', 'public_address_id']],
        ] as [$column, $group, $fields]
    ) {
        $items = Nodes($ruleForm, "items/item[@id='$column']/items/item[@id='fieldset:$group']/items/item/@id");
        if (array_diff($fields, array_map('strval', $items))) {
            Assert::fail("Missing NAT rule fields in $column / $group.");
        }
    }
    $attachment = 'CloudNatGatewayLan';
    $assignment = 'CloudNatGatewayLanAddress';
    $publicAddress = 'CloudNatGatewayPublicAddress';
    foreach (
        [
        [$gateway, 'lan_attachments_list', $attachment, 'nat_gateway_id'],
        [$gateway, 'public_addresses_list', $publicAddress, 'nat_gateway_id'],
        [$gateway, 'rules_list', 'CloudNatGatewayRule', 'nat_gateway_id'],
        [Nodes($base, "classes/class[@id='$attachment']")[0] ?? null, 'addresses_list', $assignment, 'attachment_id'],
        ] as [$owner, $field, $child, $foreignKey]
    ) {
        $set = $owner?->xpath("fields/field[@id='$field']")[0] ?? null;
        if (
            $set === null || (string) $set->attributes('xsi', true)->type !== 'AttributeLinkedSet'
            || (string) $set->linked_class !== $child || (string) $set->ext_key_to_me !== $foreignKey
            || !Nodes($owner, "presentation/details//item[@id='$field']")
        ) {
            Assert::fail("Missing navigable gateway child list: $field.");
        }
    }

    foreach (
        [$attachment => ['nat_gateway_id' => 'CloudNatGateway', 'cloud_lan_id' => 'CloudLan'],
        $assignment => ['attachment_id' => $attachment, 'address' => 'AttributeString'],
        $publicAddress => ['nat_gateway_id' => 'CloudNatGateway', 'address' => 'AttributeString']] as $class => $identity
    ) {
        $node = Nodes($base, "classes/class[@id='$class']")[0];
        foreach ($identity as $code => $target) {
            $field = Nodes($node, "fields/field[@id='$code' and is_null_allowed='false']")[0] ?? null;
            $type = $code === 'address' ? 'AttributeString' : 'AttributeExternalKey';
            if (
                $field === null || (string) $field->attributes('xsi', true)->type !== $type
                || ($type === 'AttributeExternalKey' && ((string) $field->target_class !== $target
                    || (string) $field->on_target_delete !== 'DEL_MANUAL'))
            ) {
                Assert::fail("Unexpected field in gateway inventory identity: $class.$code.");
            }
        }
        AssertIdentity($node, array_keys($identity));
    }
    foreach ([$assignment, $publicAddress] as $class) {
        $addressField = "classes/class[@id='$class']/fields/field[@id='ipaddress_id']";
        $ipam = Nodes($model, $addressField)[0] ?? null;
        $node = Nodes($model, "classes/class[@id='$class']")[0];
        if (
            !Nodes($node, "fields/field[@id='address' and @_delta='delete']")
            || !Nodes($node, "properties/naming/attributes/attribute[@id='ipaddress_id_friendlyname' and @_delta='define']")
            || !Nodes($node, "properties/reconciliation/attributes/attribute[@id='ipaddress_id' and @_delta='define']")
            || !Nodes($node, "properties/uniqueness_rules/rule/attributes/attribute[@id='ipaddress_id' and @_delta='define']")
            || Nodes($node, "presentation/list//item[@id='ipaddress_id']")
            || Nodes($base, "classes/class[@id='$class']/presentation/list//item[@id='address']")
            || Nodes($base, $addressField) || $ipam === null || (string) $ipam->target_class !== 'IPAddress'
            || (string) $ipam->attributes('xsi', true)->type !== 'AttributeExternalKey'
            || (string) $ipam->is_null_allowed !== 'false'
            || (string) $ipam->filter !== 'SELECT IPAddress WHERE org_id = :this->org_id'
            || !Nodes($model, "classes/class[@id='$class']/presentation/details//item[@id='ipaddress_id']")
        ) {
            Assert::fail('The bridge must replace the NAT address throughout the model with its required IPAM reference.');
        }
    }
}
