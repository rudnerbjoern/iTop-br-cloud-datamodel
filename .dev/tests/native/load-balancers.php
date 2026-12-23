<?php

/**
 * Verify Classic and managed load balancer routing, memberships, identities and address fields.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use PHPUnit\Framework\Assert;
use SimpleXMLElement;

/**
 * Verify Classic and managed load balancer routing, memberships, identities and address fields.
 *
 * @throws \PHPUnit\Framework\Exception If the test cannot verify the expected result.
 */
function VerifyLoadBalancerXml(SimpleXMLElement $base, SimpleXMLElement $model): void
{
    $nlbClass = 'CloudNetworkLoadBalancer';
    $managed = Nodes($base, "classes/class[@id='CloudManagedLoadBalancer' and parent='CloudNetworkResource' and properties/abstract='true']")[0] ?? null;
    $nlb = Nodes($base, "classes/class[@id='$nlbClass']")[0];
    if ($managed === null || Nodes($managed, "fields/field[@id='rules_list']")) {
        Assert::fail('The managed balancer parent must share only the network configuration.');
    }
    foreach ([$nlbClass, 'CloudApplicationLoadBalancer'] as $class) {
        $subclass = Nodes($base, "classes/class[@id='$class' and parent='CloudManagedLoadBalancer']")[0] ?? null;
        if ($subclass === null) {
            Assert::fail("$class must inherit from the managed load balancer.");
        }
        AssertIdentity($subclass, ['cloud_id', 'provider_resource_id']);
    }
    foreach (['listener', 'backend'] as $role) {
        $class = $nlbClass.ucfirst($role).'Address';
        $lan = Nodes($managed, "fields/field[@id='{$role}_lan_id' and target_class='CloudLan' and is_null_allowed='false']")[0] ?? null;
        $list = Nodes($managed, "fields/field[@id='{$role}_addresses_list']")[0] ?? null;
        if (
            (string) $lan?->filter !== 'SELECT CloudLan WHERE cloud_id = :this->cloud_id'
            || (string) $list?->linked_class !== $class || (string) $list?->ext_key_to_me !== 'load_balancer_id'
            || !Nodes($managed, "presentation/details/items/item[@id='{$role}_addresses_list']")
        ) {
            Assert::fail("Invalid load balancer LAN or address list for $role.");
        }
        $assignment = Nodes($base, "classes/class[@id='$class']")[0];
        if (!Nodes($assignment, "fields/field[@id='load_balancer_id' and target_class='CloudManagedLoadBalancer']")) {
            Assert::fail("$class must accept either concrete managed balancer.");
        }
        $ipam = Nodes($model, "classes/class[@id='$class']")[0];
        foreach (['reconciliation', 'uniqueness_rules/rule'] as $path) {
            if (
                array_map('strval', Nodes($assignment, "properties/$path/attributes/attribute/@id")) !== ['load_balancer_id', 'address']
                || !Nodes($ipam, "properties/$path/attributes/attribute[@id='ipaddress_id' and @_delta='define']")
            ) {
                Assert::fail("Invalid address identity for $class.");
            }
        }
        if (
            !Nodes($ipam, "fields/field[@id='address' and @_delta='delete']")
            || !Nodes($ipam, "fields/field[@id='ipaddress_id' and target_class='IPAddress' and on_target_delete='DEL_MANUAL']")
        ) {
            Assert::fail("The TeemIP bridge must replace the host literal for $class.");
        }
    }
    $forward = Nodes($base, "classes/class[@id='CloudNetworkLoadBalancerForwardingRule']")[0];
    if (!Nodes($forward, "fields/field[@id='load_balancer_id' and target_class='CloudNetworkLoadBalancer']")) {
        Assert::fail('Existing forwarding rules must accept only a network load balancer as owner.');
    }
    $protocol = Nodes($forward, "fields/field[@id='protocol']")[0];
    if (array_map('strval', Nodes($protocol, 'values/value/code')) !== ['tcp', 'http'] || (string) $protocol->default_value !== 'tcp') {
        Assert::fail('Forwarding rules must support TCP and HTTP with TCP as the default.');
    }
    $target = Nodes($base, "classes/class[@id='CloudNetworkLoadBalancerRuleTarget']")[0];
    $targetBridge = Nodes($model, "classes/class[@id='CloudNetworkLoadBalancerRuleTarget']")[0];
    foreach ([[$forward, ['load_balancer_id', 'provider_resource_id']], [$target, ['rule_id', 'address', 'port']]] as [$node, $expectedKeys]) {
        AssertIdentity($node, $expectedKeys);
    }
    foreach (
        [[$nlb, 'rules_list', 'CloudNetworkLoadBalancerForwardingRule', 'load_balancer_id'],
        [$forward, 'targets_list', 'CloudNetworkLoadBalancerRuleTarget', 'rule_id']] as [$owner, $code, $child, $key]
    ) {
        if (
            !Nodes($owner, "fields/field[@id='$code' and linked_class='$child' and ext_key_to_me='$key']")
            || !Nodes($owner, "relations/relation[@id='impacts']/neighbours/neighbour[attribute='$code']")
            || !Nodes($owner, "presentation/details//item[@id='$code']")
        ) {
            Assert::fail("Expected $code on {$owner['id']}.");
        }
    }
    if (
        !Nodes($target, "fields/field[@id='rule_id' and on_target_delete='DEL_AUTO']")
        || !Nodes($targetBridge, "fields/field[@id='ipaddress_id' and target_class='IPAddress' and on_target_delete='DEL_MANUAL']")
        || !Nodes($targetBridge, "fields/field[@id='address' and @_delta='delete']")
    ) {
        Assert::fail('Removing a rule must remove its memberships and preserve target address objects.');
    }
    $albForwardClass = 'CloudApplicationLoadBalancerForwardingRule';
    $httpRuleClass = 'CloudApplicationLoadBalancerHttpRule';
    $groupClass = 'CloudLoadBalancerTargetGroup';
    foreach (
        [$albForwardClass => ['load_balancer_id', 'provider_resource_id'],
        $httpRuleClass => ['forwarding_rule_id', 'name'], $groupClass => ['org_id', 'provider_resource_id']] as $class => $key
    ) {
        $node = Nodes($base, "classes/class[@id='$class']")[0] ?? null;
        AssertIdentity($node, $key);
    }
    foreach (
        ['CloudApplicationLoadBalancer' => ['rules_list', $albForwardClass, 'load_balancer_id'],
        $albForwardClass => ['http_rules_list', $httpRuleClass, 'forwarding_rule_id'],
        $groupClass => ['used_by_list', $httpRuleClass, 'target_group_id']] as $owner => [$tab, $child, $key]
    ) {
        $node = Nodes($base, "classes/class[@id='$owner']")[0];
        if (
            !Nodes($node, "fields/field[@id='$tab' and linked_class='$child' and ext_key_to_me='$key']")
            || !Nodes($node, "presentation/details//item[@id='$tab']")
        ) {
            Assert::fail("Missing $owner relationship tab $tab.");
        }
    }
    $memberClass = 'CloudLoadBalancerTargetGroupMember';
    $group = Nodes($base, "classes/class[@id='$groupClass']")[0];
    $member = Nodes($base, "classes/class[@id='$memberClass']")[0] ?? null;
    $memberBridge = Nodes($model, "classes/class[@id='$memberClass']")[0] ?? null;
    if ($member === null || $memberBridge === null) {
        Assert::fail('Both models must declare the load balancer target group member.');
    }
    $maintenance = $member->xpath("fields/field[@id='maintenance_enabled']")[0] ?? null;
    if (
        $maintenance === null || (string) $maintenance->attributes('xsi', true)->type !== 'AttributeEnum'
        || (string) $maintenance->is_null_allowed !== 'true' || (string) $maintenance->default_value !== ''
        || array_diff(['enabled', 'disabled'], array_map('strval', Nodes($maintenance, 'values/value/code')))
        || count(Nodes($maintenance, 'values/value')) !== 2
    ) {
        Assert::fail('An unreported maintenance setting must remain distinct from enabled and disabled.');
    }
    if (
        !Nodes($group, "fields/field[@id='targets_list' and linked_class='$memberClass' and ext_key_to_me='target_group_id']")
        || !Nodes($group, "presentation/details//item[@id='targets_list']")
        || !$member->xpath("fields/field[@id='target_group_id' and target_class='$groupClass' and on_target_delete='DEL_AUTO']")
        || !$memberBridge->xpath("fields/field[@id='address' and @_delta='delete']")
        || !Nodes($memberBridge, "fields/field[@id='ipaddress_id' and target_class='IPAddress' and on_target_delete='DEL_MANUAL']")
    ) {
        Assert::fail('Each target group must own its target memberships and preserve the referenced IPAM addresses.');
    }
    $httpRule = Nodes($base, "classes/class[@id='$httpRuleClass']")[0];
    if (
        array_map('strval', Nodes($httpRule, "fields/field[@id='action']/values/value/code")) !== ['forward', 'redirect', 'static']
        || (string) Nodes($httpRule, "fields/field[@id='conditions']")[0]->attributes('xsi', true)->type !== 'AttributeText'
    ) {
        Assert::fail('Each HTTP rule must retain the action and its ordered condition text.');
    }
    $classic = Nodes($base, "classes/class[@id='CloudClassicLoadBalancer' and parent='CloudNetworkResource']")[0];
    $linkClass = 'lnkCloudClassicLoadBalancerToLogicalInterface';
    $pair = Nodes($base, "classes/class[@id='$linkClass']")[0];
    AssertIdentity($pair, ['load_balancer_id', 'logicalinterface_id']);
    AssertIdentity($classic, ['cloud_id', 'provider_resource_id']);
    foreach (
        ['CloudClassicLoadBalancer' => ['logicalinterfaces_list', 'load_balancer_id', 'logicalinterface_id'],
        'LogicalInterface' => ['classic_load_balancers_list', 'logicalinterface_id', 'load_balancer_id']] as $class => [$tab, $owner, $remote]
    ) {
        $relation = Nodes($base, "classes/class[@id='$class']/fields/field[@id='$tab' and linked_class='$linkClass'"
            ." and ext_key_to_me='$owner' and ext_key_to_remote='$remote']");
        if (!$relation || !Nodes($base, "classes/class[@id='$class']/presentation/details//item[@id='$tab']")) {
            Assert::fail("Missing classic load balancer membership on $class.");
        }
    }
    if (
        !Nodes($base, "classes/class[@id='LogicalInterface']/relations/relation[@id='impacts']//neighbour[attribute='classic_load_balancers_list']")
        || !Nodes($model, "classes/class[@id='CloudClassicLoadBalancer']/fields/field[@id='ip_address' and @_delta='delete']")
        || !Nodes($model, "classes/class[@id='CloudClassicLoadBalancer']/fields/field[@id='ip_address_id' and target_class='IPAddress']")
    ) {
        Assert::fail('Unexpected classic load balancer lifecycle, dependency graph or address replacement.');
    }
}
