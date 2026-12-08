<?php

/**
 * Installed model checks for application listeners, HTTP routing and shared target groups.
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
 * Build an unsaved routing fixture for validation or later insertion.
 *
 * @param string $class Instantiable iTop class of the fixture.
 * @param array<string,mixed> $fields Attribute codes and values to assign to the new object.
 * @return DBObject Unsaved object with the supplied values.
 * @throws \CoreException If iTop cannot instantiate the class or assign an attribute.
 */
function routingObject(string $class, array $fields): DBObject
{
    $object = MetaModel::NewObject($class);
    foreach ($fields as $code => $value) {
        $object->Set($code, $value);
    }
    return $object;
}

/**
 * Compare the one-hop impacts graph with the expected objects of a single class.
 *
 * @param DBObject $source Object from which to traverse the impacts relation.
 * @param bool $down True for downstream impacts, false for upstream dependencies.
 * @param string $class Class whose objects are compared in the resulting graph.
 * @param list<DBObject> $expected Expected neighbours of that class, in any order.
 * @return void
 * @throws RuntimeException If the actual and expected sets of neighbour IDs differ.
 */
function assertRoutingNeighbours(DBObject $source, bool $down, string $class, array $expected): void
{
    $graph = $down ? MetaModel::GetRelatedObjectsDown('impacts', [$source], 1)
        : MetaModel::GetRelatedObjectsUp('impacts', [$source], 1);
    $ids =
        /**
         * Extract an object's integer ID for the graph comparison.
         *
         * @param DBObject $object Expected or observed neighbour of the routing fixture.
         * @return int Persistent iTop object ID.
         */
        static fn (DBObject $object): int => (int) $object->GetKey();
    $actualIds = array_map($ids, $graph->GetObjectsByClass()[$class] ?? []);
    $expectedIds = array_map($ids, $expected);
    sort($actualIds);
    sort($expectedIds);
    if ($actualIds !== $expectedIds) {
        throw new RuntimeException("Unexpected $class impact neighbours of " . $source->GetName() . '.');
    }
}

/**
 * Exercise member identity, weight, maintenance, impact relations and deletion in the test database.
 *
 * @param DBObject $group Persisted target group used for the membership checks.
 * @param string $hostField Installed endpoint field, either address or ipaddress_id.
 * @param int|string $host IPv4 literal for address, or a TeemIP address object ID for ipaddress_id.
 * @param int|string|null $ipv6Host IPv6 endpoint in the same representation, or null to skip the IPv6 case.
 * @return void
 * @throws RuntimeException If the model or the observed membership behaviour fails a test assertion.
 */
function verifyTargetGroupMembers(DBObject $group, string $hostField, int|string $host, int|string|null $ipv6Host): void
{
    $class = 'CloudLoadBalancerTargetGroupMember';
    $otherAddress = $hostField === 'address' ? 'ipaddress_id' : 'address';
    $identity = MetaModel::GetReconcKeys($class);
    sort($identity);
    if ($identity !== [$hostField, 'port', 'target_group_id'] || MetaModel::IsValidAttCode($class, $otherAddress)
        || !in_array($hostField, MetaModel::FlattenZList(MetaModel::GetZListItems($class, 'details')), true)) {
        throw new RuntimeException('Each installed profile must use its single target address field for identity and display.');
    }
    $otherGroup = routingObject(get_class($group), [
        'name' => 'Secondary target group', 'org_id' => $group->Get('org_id'),
        'provider_resource_id' => '5ac89ab7-b12e-4386-b7ea-1497f1b6ca7b', 'algorithm' => 'round_robin',
    ]);
    $otherGroup->DBInsert();
    $endpoint = [$hostField => $host, 'target_group_id' => $group->GetKey(), 'port' => 80, 'weight' => 0];
    $first = routingObject($class, $endpoint);
    $first->DBInsert();
    $second = routingObject($class, ['port' => 443, 'weight' => 256, 'maintenance_enabled' => 'disabled'] + $endpoint);
    $second->DBInsert();
    $independent = routingObject($class, [
        'target_group_id' => $otherGroup->GetKey(), 'maintenance_enabled' => 'enabled',
    ] + $endpoint);
    $independent->DBInsert();
    foreach ([[$first, 0, null], [$second, 256, 'disabled'], [$independent, 0, 'enabled']] as [$member, $weight, $maintenance]) {
        $member->Reload();
        if ((int) $member->Get('weight') !== $weight || $member->Get('maintenance_enabled') !== $maintenance
            || (string) $member->Get($hostField) !== (string) $host) {
            throw new RuntimeException(sprintf('Target port %d stored weight %s and maintenance %s, expected %d and %s.',
                $member->Get('port'), $member->Get('weight'), var_export($member->Get('maintenance_enabled'), true),
                $weight, var_export($maintenance, true)));
        }
    }
    foreach (['enabled', 'disabled', null] as $maintenance) {
        $first->Set('maintenance_enabled', $maintenance);
        $first->DBUpdate();
        $first->Reload();
        if ($first->Get('maintenance_enabled') !== $maintenance) {
            throw new RuntimeException('Changing maintenance must preserve the difference between unknown, disabled and enabled.');
        }
    }
    $duplicate = routingObject($class, ['weight' => 32, 'maintenance_enabled' => 'enabled'] + $endpoint);
    if ($duplicate->CheckToWrite()[0]) {
        throw new RuntimeException('A target cannot appear twice in one group at the same address and port.');
    }
    foreach ([['port', 0], ['port', 65536], ['weight', 257], ['weight', -1]] as [$field, $value]) {
        $first->Set($field, $value);
        if ($first->CheckToWrite()[0]) {
            throw new RuntimeException("Target group member accepted an out-of-range $field.");
        }
        $first->Reload();
    }
    $group->Reload();
    $otherGroup->Reload();
    $ports = array_map('intval', $group->Get('targets_list')->GetColumnAsArray('port', false));
    sort($ports);
    if ($ports !== [80, 443]
        || $otherGroup->Get('targets_list')->GetColumnAsArray('id', false) != [$independent->GetKey()]) {
        throw new RuntimeException('Each group must list just its own endpoints and ports.');
    }
    assertRoutingNeighbours($group, true, $class, [$first, $second]);
    assertRoutingNeighbours($otherGroup, true, $class, [$independent]);
    foreach ([[$first, $group], [$second, $group], [$independent, $otherGroup]] as [$member, $owner]) {
        assertRoutingNeighbours($member, false, get_class($group), [$owner]);
    }
    if ($ipv6Host !== null) {
        $ipv6 = routingObject($class, [$hostField => $ipv6Host] + $endpoint);
        $ipv6->DBInsert();
        $ipv6->Reload();
        if ((string) $ipv6->Get($hostField) !== (string) $ipv6Host) {
            throw new RuntimeException('An IPv6 target must keep its own address on the same group and port.');
        }
        if ($hostField === 'address') {
            $ipv6->Set('address', '2001:0db8::27');
            if ($ipv6->CheckToWrite()[0]) {
                throw new RuntimeException('A standalone target group member must reject a noncanonical IPv6 literal.');
            }
        }
        $ipv6->Reload();
        $ipv6->DBDelete();
    }
    $independentId = $independent->GetKey();
    $first->DBDelete();
    $group->Reload();
    if ($group->Get('targets_list')->GetColumnAsArray('id', false) != [$second->GetKey()]
        || MetaModel::GetObject($class, $independentId, false) === null
        || ($hostField === 'ipaddress_id' && MetaModel::GetObject('IPAddress', $host, false) === null)) {
        throw new RuntimeException('Deleting a target must preserve other memberships and the independent IP address.');
    }
    $otherGroup->DBDelete();
    if (MetaModel::GetObject($class, $independentId, false) !== null
        || MetaModel::GetObject($class, $second->GetKey(), false) === null
        || ($hostField === 'ipaddress_id' && MetaModel::GetObject('IPAddress', $host, false) === null)) {
        throw new RuntimeException('Deleting a group must remove just its memberships and preserve the referenced IP address.');
    }
    echo "Target group member identity, IP address ownership, maintenance, weights and impact relations passed.\n";
}

/**
 * Exercise listener ownership, HTTP rule ordering, target groups and one-hop impacts in the installed model.
 *
 * @param DBObject $alb Persisted application load balancer used as the primary routing fixture.
 * @param int $foreignLanId ID of a LAN in another Cloud used to check isolation between balancers.
 * @param string $hostField Installed endpoint field, either address or ipaddress_id.
 * @param int|string $host IPv4 literal for address, or a TeemIP address object ID for ipaddress_id.
 * @param int|string|null $ipv6Host IPv6 endpoint in the same representation, or null to skip the IPv6 case.
 * @return void
 * @throws RuntimeException If a routing or target group assertion fails.
 */
function verifyApplicationRouting(DBObject $alb, int $foreignLanId, string $hostField, int|string $host, int|string|null $ipv6Host): void
{
    $listenerClass = 'CloudApplicationLoadBalancerForwardingRule';
    $httpClass = 'CloudApplicationLoadBalancerHttpRule';
    $groupClass = 'CloudLoadBalancerTargetGroup';
    $addressClass = 'CloudNetworkLoadBalancerListenerAddress';
    $foreignLan = MetaModel::GetObject('CloudLan', $foreignLanId);
    $owners = [$alb];
    foreach ([
        ['Sibling ingress', '82119cd9-7ea0-4ee2-ac60-a664b13435e8', $alb->Get('cloud_id'), $alb->Get('listener_lan_id'), $alb->Get('backend_lan_id')],
        ['Remote ingress', '8575371c-97c8-4417-943d-5728282e9130', $foreignLan->Get('cloud_id'), $foreignLanId, $foreignLanId],
    ] as [$name, $uuid, $cloudId, $listenerLan, $backendLan]) {
        $owner = routingObject('CloudApplicationLoadBalancer', [
            'name' => $name, 'provider_resource_id' => $uuid, 'org_id' => $alb->Get('org_id'),
            'cloud_id' => $cloudId, 'listener_lan_id' => $listenerLan, 'backend_lan_id' => $backendLan,
        ]);
        $owner->DBInsert();
        $assignment = routingObject($addressClass, ['load_balancer_id' => $owner->GetKey(), $hostField => $host]);
        $assignment->DBInsert();
        $owners[] = $owner;
    }

    $listeners = [];
    $assignments = [];
    $listenerFields = [
        'name' => 'Application listener', 'provider_resource_id' => '60bce671-cf0d-41c1-8cdc-e46d21afe076',
        'listener_port' => 443, 'protocol' => 'https',
    ];
    foreach ($owners as $owner) {
        $owner->Reload();
        $assignment = $owner->Get('listener_addresses_list')->Fetch();
        $assignments[] = $assignment;
        $listener = routingObject($listenerClass, $listenerFields + [
            'load_balancer_id' => $owner->GetKey(), 'listener_address_id' => $assignment->GetKey(),
        ]);
        $listener->DBInsert();
        $listeners[] = $listener;
        $owner->Reload();
        if ($owner->Get('rules_list')->GetColumnAsArray('id', false) != [$listener->GetKey()]) {
            throw new RuntimeException('Each ALB must expose precisely its own listener despite matching names, UUIDs and host addresses.');
        }
        assertRoutingNeighbours($owner, true, $listenerClass, [$listener]);
        assertRoutingNeighbours($listener, false, get_class($owner), [$owner]);
    }
    [$listener, $sibling] = $listeners;
    foreach (array_slice($assignments, 1) as $foreign) {
        $listener->Set('listener_address_id', $foreign->GetKey());
        if ($listener->CheckToWrite()[0]) {
            throw new RuntimeException('The listener accepted another ALB assignment for an identical IP literal.');
        }
    }
    $listener->Reload();
    $duplicateListener = routingObject($listenerClass, [
        'load_balancer_id' => $alb->GetKey(), 'listener_address_id' => $assignments[0]->GetKey(),
        'name' => 'Renamed listener', 'protocol' => 'http', 'listener_port' => 80,
        'provider_resource_id' => $listener->Get('provider_resource_id'),
    ]);
    if ($duplicateListener->CheckToWrite()[0]) {
        throw new RuntimeException('A change of name, protocol or port must not create another listener for the same provider UUID.');
    }

    $groupFields = [
        'name' => 'Application pool', 'org_id' => $alb->Get('org_id'), 'algorithm' => 'round_robin',
        'provider_resource_id' => '140ae0e3-9fb5-4434-a1ec-d51f0ddb0f4e', 'protocol' => 'HTTP', 'protocol_version' => 'HTTP1',
    ];
    $group = routingObject($groupClass, $groupFields);
    $group->DBInsert();
    $duplicateGroup = routingObject($groupClass, ['name' => 'Renamed pool'] + $groupFields);
    if ($duplicateGroup->CheckToWrite()[0]) {
        throw new RuntimeException('A second target group with the same organization and provider UUID must be rejected.');
    }
    $conditions = "HEADER X-Environment EQUALS preview\nPATH STARTS_WITH /api";
    $forwardFields = ['name' => 'Send application traffic', 'action' => 'forward', 'target_group_id' => $group->GetKey(),
        'position' => 3, 'conditions' => $conditions];
    $forward = routingObject($httpClass, $forwardFields + ['forwarding_rule_id' => $listener->GetKey()]);
    $forward->DBInsert();
    $shared = routingObject($httpClass, $forwardFields + ['forwarding_rule_id' => $sibling->GetKey()]);
    $shared->DBInsert();
    $redirect = routingObject($httpClass, ['name' => 'Redirect old path', 'forwarding_rule_id' => $listener->GetKey(),
        'action' => 'redirect', 'position' => 2, 'redirect_location' => 'https://app.example.org/new', 'status_code' => 308]);
    $redirect->DBInsert();
    $static = routingObject($httpClass, ['name' => 'Maintenance response', 'forwarding_rule_id' => $listener->GetKey(),
        'action' => 'static', 'position' => 1, 'status_code' => 503]);
    $static->DBInsert();

    $listener->Reload();
    $forward->Reload();
    $redirect->Reload();
    $static->Reload();
    $order = MetaModel::GetOrderByDefault($httpClass);
    if (array_key_first($order) !== 'position' || !$order['position']
        || $listener->Get('http_rules_list')->GetColumnAsArray('id', false) != [$static->GetKey(), $redirect->GetKey(), $forward->GetKey()]
        || $forward->Get('conditions') !== $conditions || $redirect->Get('redirect_location') !== 'https://app.example.org/new'
        || (int) $redirect->Get('status_code') !== 308 || (int) $static->Get('status_code') !== 503) {
        throw new RuntimeException('The routing list must retain provider order, conditions and action-specific values.');
    }
    $duplicate = routingObject($httpClass, ['forwarding_rule_id' => $listener->GetKey(), 'position' => 4] + $forwardFields);
    if ($duplicate->CheckToWrite()[0]) {
        throw new RuntimeException('Moving a named HTTP rule must keep its identity under the same listener.');
    }
    $forward->Set('position', 1);
    $forward->DBUpdate();
    $static->Set('position', 3);
    $static->DBUpdate();
    $listener->Reload();
    if ($listener->Get('http_rules_list')->GetColumnAsArray('id', false) != [$forward->GetKey(), $redirect->GetKey(), $static->GetKey()]) {
        throw new RuntimeException('Reordering must preserve the existing HTTP rule objects.');
    }

    foreach ([[$forward, 'target_group_id', 0], [$redirect, 'redirect_location', ''], [$redirect, 'status_code', 200],
        [$forward, 'status_code', 200], [$redirect, 'target_group_id', $group->GetKey()], [$static, 'status_code', 600],
        [$static, 'redirect_location', 'https://app.example.org/new'], [$static, 'position', 0]] as [$rule, $field, $invalid]) {
        $rule->Set($field, $invalid);
        if ($rule->CheckToWrite()[0]) {
            throw new RuntimeException("The HTTP routing action accepted an invalid $field.");
        }
        $rule->Reload();
    }
    $group->Reload();
    $uses = array_map('intval', $group->Get('used_by_list')->GetColumnAsArray('id', false));
    sort($uses);
    if ($uses !== [(int) $forward->GetKey(), (int) $shared->GetKey()]) {
        throw new RuntimeException('A shared target group must list just the forwarding actions that reference it.');
    }
    assertRoutingNeighbours($listener, true, $httpClass, [$forward, $redirect, $static]);
    assertRoutingNeighbours($sibling, true, $httpClass, [$shared]);
    assertRoutingNeighbours($group, true, $httpClass, [$forward, $shared]);
    foreach ([[$forward, $listener], [$redirect, $listener], [$static, $listener], [$shared, $sibling]] as [$rule, $parent]) {
        assertRoutingNeighbours($rule, false, $listenerClass, [$parent]);
        assertRoutingNeighbours($rule, false, $groupClass, $rule->Get('action') === 'forward' ? [$group] : []);
    }
    $forward->DBDelete();
    $group->Reload();
    if ($group->Get('used_by_list')->GetColumnAsArray('id', false) != [$shared->GetKey()]) {
        throw new RuntimeException('Removing one forwarding action must preserve the target group and its other use.');
    }
    verifyTargetGroupMembers($group, $hostField, $host, $ipv6Host);
    echo "Application listener identity, HTTP actions, ordering, conditions and shared target group impact relations passed.\n";
}
