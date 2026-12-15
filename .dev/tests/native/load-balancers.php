<?php

/**
 * Verify Classic and managed load balancer routing, memberships, identities and address fields.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use RuntimeException;
use SimpleXMLElement;

/** Verify Classic and managed load balancer routing, memberships, identities and address fields. */
function VerifyLoadBalancerXml(SimpleXMLElement $base, SimpleXMLElement $model): void
{
    $nlbClass = 'CloudNetworkLoadBalancer';
    $managed = $base->xpath("classes/class[@id='CloudManagedLoadBalancer' and parent='CloudNetworkResource' and properties/abstract='true']")[0] ?? null;
    $nlb = $base->xpath("classes/class[@id='$nlbClass']")[0];
    if ($managed === null || $managed->xpath("fields/field[@id='rules_list']")) {
        throw new RuntimeException('The managed balancer parent must share only the network configuration.');
    }
    foreach ([$nlbClass, 'CloudApplicationLoadBalancer'] as $class) {
        $subclass = $base->xpath("classes/class[@id='$class' and parent='CloudManagedLoadBalancer']")[0] ?? null;
        if ($subclass === null) {
            throw new RuntimeException("$class must inherit from the managed load balancer.");
        }
        AssertIdentity($subclass, ['cloud_id', 'provider_resource_id']);
    }
    foreach (['listener', 'backend'] as $role) {
        $class = $nlbClass.ucfirst($role).'Address';
        $lan = $managed->xpath("fields/field[@id='{$role}_lan_id' and target_class='CloudLan' and is_null_allowed='false']")[0] ?? null;
        $list = $managed->xpath("fields/field[@id='{$role}_addresses_list']")[0] ?? null;
        if (
            (string) $lan?->filter !== 'SELECT CloudLan WHERE cloud_id = :this->cloud_id'
            || (string) $list?->linked_class !== $class || (string) $list?->ext_key_to_me !== 'load_balancer_id'
            || !$managed->xpath("presentation/details/items/item[@id='{$role}_addresses_list']")
        ) {
            throw new RuntimeException("Invalid load balancer LAN or address list for $role.");
        }
        $assignment = $base->xpath("classes/class[@id='$class']")[0];
        if (!$assignment->xpath("fields/field[@id='load_balancer_id' and target_class='CloudManagedLoadBalancer']")) {
            throw new RuntimeException("$class must accept either concrete managed balancer.");
        }
        $ipam = $model->xpath("classes/class[@id='$class']")[0];
        foreach (['reconciliation', 'uniqueness_rules/rule'] as $path) {
            if (
                array_map('strval', $assignment->xpath("properties/$path/attributes/attribute/@id")) !== ['load_balancer_id', 'address']
                || !$ipam->xpath("properties/$path/attributes/attribute[@id='ipaddress_id' and @_delta='define']")
            ) {
                throw new RuntimeException("Invalid address identity for $class.");
            }
        }
        if (
            !$ipam->xpath("fields/field[@id='address' and @_delta='delete']")
            || !$ipam->xpath("fields/field[@id='ipaddress_id' and target_class='IPAddress' and on_target_delete='DEL_MANUAL']")
        ) {
            throw new RuntimeException("The TeemIP bridge must replace the host literal for $class.");
        }
    }
    $forward = $base->xpath("classes/class[@id='CloudNetworkLoadBalancerForwardingRule']")[0];
    if (!$forward->xpath("fields/field[@id='load_balancer_id' and target_class='CloudNetworkLoadBalancer']")) {
        throw new RuntimeException('Existing forwarding rules must accept only a network load balancer as owner.');
    }
    $protocol = $forward->xpath("fields/field[@id='protocol']")[0];
    if (array_map('strval', $protocol->xpath('values/value/code')) !== ['tcp', 'http'] || (string) $protocol->default_value !== 'tcp') {
        throw new RuntimeException('Forwarding rules must support TCP and HTTP with TCP as the default.');
    }
    $target = $base->xpath("classes/class[@id='CloudNetworkLoadBalancerRuleTarget']")[0];
    $targetBridge = $model->xpath("classes/class[@id='CloudNetworkLoadBalancerRuleTarget']")[0];
    foreach ([[$forward, ['load_balancer_id', 'provider_resource_id']], [$target, ['rule_id', 'address', 'port']]] as [$node, $expectedKeys]) {
        AssertIdentity($node, $expectedKeys);
    }
    foreach (
        [[$nlb, 'rules_list', 'CloudNetworkLoadBalancerForwardingRule', 'load_balancer_id'],
        [$forward, 'targets_list', 'CloudNetworkLoadBalancerRuleTarget', 'rule_id']] as [$owner, $code, $child, $key]
    ) {
        if (
            !$owner->xpath("fields/field[@id='$code' and linked_class='$child' and ext_key_to_me='$key']")
            || !$owner->xpath("relations/relation[@id='impacts']/neighbours/neighbour[attribute='$code']")
            || !$owner->xpath("presentation/details//item[@id='$code']")
        ) {
            throw new RuntimeException("Expected $code on {$owner['id']}.");
        }
    }
    if (
        !$target->xpath("fields/field[@id='rule_id' and on_target_delete='DEL_AUTO']")
        || !$targetBridge->xpath("fields/field[@id='ipaddress_id' and target_class='IPAddress' and on_target_delete='DEL_MANUAL']")
        || !$targetBridge->xpath("fields/field[@id='address' and @_delta='delete']")
    ) {
        throw new RuntimeException('Removing a rule must remove its memberships and preserve target address objects.');
    }
    $albForwardClass = 'CloudApplicationLoadBalancerForwardingRule';
    $httpRuleClass = 'CloudApplicationLoadBalancerHttpRule';
    $groupClass = 'CloudLoadBalancerTargetGroup';
    foreach (
        [$albForwardClass => ['load_balancer_id', 'provider_resource_id'],
        $httpRuleClass => ['forwarding_rule_id', 'name'], $groupClass => ['org_id', 'provider_resource_id']] as $class => $key
    ) {
        $node = $base->xpath("classes/class[@id='$class']")[0] ?? null;
        AssertIdentity($node, $key);
    }
    foreach (
        ['CloudApplicationLoadBalancer' => ['rules_list', $albForwardClass, 'load_balancer_id'],
        $albForwardClass => ['http_rules_list', $httpRuleClass, 'forwarding_rule_id'],
        $groupClass => ['used_by_list', $httpRuleClass, 'target_group_id']] as $owner => [$tab, $child, $key]
    ) {
        $node = $base->xpath("classes/class[@id='$owner']")[0];
        if (
            !$node->xpath("fields/field[@id='$tab' and linked_class='$child' and ext_key_to_me='$key']")
            || !$node->xpath("presentation/details//item[@id='$tab']")
        ) {
            throw new RuntimeException("Missing $owner relationship tab $tab.");
        }
    }
    $memberClass = 'CloudLoadBalancerTargetGroupMember';
    $group = $base->xpath("classes/class[@id='$groupClass']")[0];
    $member = $base->xpath("classes/class[@id='$memberClass']")[0] ?? null;
    $memberBridge = $model->xpath("classes/class[@id='$memberClass']")[0] ?? null;
    $maintenance = $member?->xpath("fields/field[@id='maintenance_enabled']")[0] ?? null;
    if (
        $maintenance === null || (string) $maintenance->attributes('xsi', true)->type !== 'AttributeEnum'
        || (string) $maintenance->is_null_allowed !== 'true' || (string) $maintenance->default_value !== ''
        || array_diff(['enabled', 'disabled'], array_map('strval', $maintenance->xpath('values/value/code')))
        || count($maintenance->xpath('values/value')) !== 2
    ) {
        throw new RuntimeException('An unreported maintenance setting must remain distinct from enabled and disabled.');
    }
    if (
        !$group->xpath("fields/field[@id='targets_list' and linked_class='$memberClass' and ext_key_to_me='target_group_id']")
        || !$group->xpath("presentation/details//item[@id='targets_list']")
        || !$member?->xpath("fields/field[@id='target_group_id' and target_class='$groupClass' and on_target_delete='DEL_AUTO']")
        || !$memberBridge?->xpath("fields/field[@id='address' and @_delta='delete']")
        || !$memberBridge->xpath("fields/field[@id='ipaddress_id' and target_class='IPAddress' and on_target_delete='DEL_MANUAL']")
    ) {
        throw new RuntimeException('Each target group must own its target memberships and preserve the referenced IPAM addresses.');
    }
    $httpRule = $base->xpath("classes/class[@id='$httpRuleClass']")[0];
    if (
        array_map('strval', $httpRule->xpath("fields/field[@id='action']/values/value/code")) !== ['forward', 'redirect', 'static']
        || (string) $httpRule->xpath("fields/field[@id='conditions']")[0]->attributes('xsi', true)->type !== 'AttributeText'
    ) {
        throw new RuntimeException('Each HTTP rule must retain the action and its ordered condition text.');
    }
    $classic = $base->xpath("classes/class[@id='CloudClassicLoadBalancer' and parent='CloudNetworkResource']")[0];
    $linkClass = 'lnkCloudClassicLoadBalancerToLogicalInterface';
    $pair = $base->xpath("classes/class[@id='$linkClass']")[0];
    AssertIdentity($pair, ['load_balancer_id', 'logicalinterface_id']);
    AssertIdentity($classic, ['cloud_id', 'provider_resource_id']);
    foreach (
        ['CloudClassicLoadBalancer' => ['logicalinterfaces_list', 'load_balancer_id', 'logicalinterface_id'],
        'LogicalInterface' => ['classic_load_balancers_list', 'logicalinterface_id', 'load_balancer_id']] as $class => [$tab, $owner, $remote]
    ) {
        $relation = $base->xpath("classes/class[@id='$class']/fields/field[@id='$tab' and linked_class='$linkClass'"
            ." and ext_key_to_me='$owner' and ext_key_to_remote='$remote']");
        if (!$relation || !$base->xpath("classes/class[@id='$class']/presentation/details//item[@id='$tab']")) {
            throw new RuntimeException("Missing classic load balancer membership on $class.");
        }
    }
    if (
        !$base->xpath("classes/class[@id='LogicalInterface']/relations/relation[@id='impacts']//neighbour[attribute='classic_load_balancers_list']")
        || !$model->xpath("classes/class[@id='CloudClassicLoadBalancer']/fields/field[@id='ip_address' and @_delta='delete']")
        || !$model->xpath("classes/class[@id='CloudClassicLoadBalancer']/fields/field[@id='ip_address_id' and target_class='IPAddress']")
    ) {
        throw new RuntimeException('Unexpected classic load balancer lifecycle, dependency graph or address replacement.');
    }
}
