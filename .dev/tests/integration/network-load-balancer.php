<?php

/**
 * Verify listener ownership, scoped forwarding rules and target identity.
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
 * Reuse rule IDs across balancers and verify routing targets remain independently owned.
 *
 * @return array{0:\CloudNetworkLoadBalancer,1:\CloudNetworkLoadBalancerForwardingRule} Second balancer and the rule on the original balancer.
 * @throws \RuntimeException If a required fixture or installed model assertion fails.
 */
function VerifyNlbRouting(DBObject $balancer, FixtureAddresses $addresses): array
{
    $otherBalancer = MetaModel::NewObject('CloudNetworkLoadBalancer');
    $otherBalancer->Set('name', 'Second ingress');
    $otherBalancer->Set('provider_resource_id', '0ac26b88-9ca4-46ce-a623-199f73cf28b0');
    foreach (['org_id', 'cloud_id', 'listener_lan_id', 'backend_lan_id'] as $field) {
        $otherBalancer->Set($field, $balancer->Get($field));
    }
    $otherBalancer->DBInsert();

    // Deliberately reuse rule UUID, listener and target endpoints across two independent balancers.
    $paths = [];
    foreach ([$balancer, $otherBalancer] as $owner) {
        $listener = MetaModel::NewObject('CloudNetworkLoadBalancerListenerAddress');
        $listener->Set('load_balancer_id', $owner->GetKey());
        $listener->Set($addresses->sField, $addresses->Value('192.0.2.10'));
        $listener->DBInsert();
        $forward = MetaModel::NewObject('CloudNetworkLoadBalancerForwardingRule');
        $forward->Set('name', 'Example HTTP forwarding');
        $forward->Set('protocol', 'http');
        $forward->Set('provider_resource_id', 'cfe95df5-6d3e-4e51-8490-2234dc4044dc');
        $forward->Set('load_balancer_id', $owner->GetKey());
        $forward->Set('listener_address_id', $listener->GetKey());
        $forward->Set('listener_port', 80);
        $forward->DBInsert();
        $target = MetaModel::NewObject('CloudNetworkLoadBalancerRuleTarget');
        $target->Set('rule_id', $forward->GetKey());
        $target->Set($addresses->sField, $addresses->Value('192.0.2.11'));
        $target->Set('port', 8443);
        $target->Set('weight', 0);
        $target->DBInsert();
        $paths[] = [$owner, $forward, $target];
    }
    foreach ($paths as [$owner, $rule, $membership]) {
        foreach ([[$owner, $rule], [$rule, $membership]] as [$parent, $child]) {
            AssertDirectImpact($parent, $child);
        }
    }
    foreach (['CloudNetworkLoadBalancerForwardingRule' => ['down', 'up'], 'CloudNetworkLoadBalancerRuleTarget' => ['up']] as $class => $directions) {
        $actions = MetaModel::EnumRelationsEx($class)['impacts'] ?? [];
        if (array_diff($directions, array_keys($actions))) {
            throw new RuntimeException("The native relationship menu for $class is missing a forwarding impact direction.");
        }
    }
    [$balancer, $forward, $target] = $paths[0];
    $forward->Reload();
    $balancer->Reload();
    if (
        $forward->Get('protocol') !== 'http'
        || (int) $balancer->Get('rules_list')->Fetch()->GetKey() !== (int) $forward->GetKey()
        || (int) $forward->Get('targets_list')->Fetch()->GetKey() !== (int) $target->GetKey()
        || (int) $target->Get('weight') !== 0 || !MetaModel::IsValidAttCode('CloudNetworkLoadBalancerRuleTarget', $addresses->sField)
        || MetaModel::IsValidAttCode('CloudNetworkLoadBalancerRuleTarget', $addresses->bHasBridge ? 'address' : 'ipaddress_id')
    ) {
        throw new RuntimeException('The forwarding rule must own its zero-weight target in the installed address representation.');
    }
    $duplicate = MetaModel::NewObject('CloudNetworkLoadBalancerRuleTarget');
    $duplicate->Set('rule_id', $forward->GetKey());
    $duplicate->Set($addresses->sField, $target->Get($addresses->sField));
    $duplicate->Set('port', 8443);
    if ($duplicate->CheckToWrite()[0]) {
        throw new RuntimeException('A target endpoint can appear only once on a rule.');
    }
    $duplicate->Set('port', 8444);
    if (!$duplicate->CheckToWrite()[0]) {
        throw new RuntimeException('A different port on the same host is a separate target endpoint.');
    }
    if (!$addresses->bHasBridge) {
        $duplicate->Set('address', '2001:0db8::1');
        if ($duplicate->CheckToWrite()[0]) {
            throw new RuntimeException('Bare targets must reject a noncanonical IP address.');
        }
        $duplicate->Set('address', '2001:db8::1');
        if (!$duplicate->CheckToWrite()[0]) {
            throw new RuntimeException('Bare targets must accept the corresponding canonical IP address.');
        }
    }
    $forward->Set('listener_port', 65536);
    $target->Set('weight', 257);
    if ($forward->CheckToWrite()[0] || $target->CheckToWrite()[0]) {
        throw new RuntimeException('Listener ports and target weights must stay within their supported ranges.');
    }
    echo "Load balancer forwarding rule and target identity passed.\n";
    return [$otherBalancer, $forward];
}
