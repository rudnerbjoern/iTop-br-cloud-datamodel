<?php

/**
 * Verify shared balancer LANs, address sets and Classic NIC memberships.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use DBObject;
use MetaModel;
use RuntimeException;

/** Compare the shared managed network, concrete routing and Classic membership models. */
/**
 * @param list<DBObject> $aVpnGateways
 * @throws \RuntimeException If a required fixture or installed model assertion fails.
 */
function VerifyBalancerMemberships(
    DBObject $secondCloud,
    DBObject $lan,
    DBObject $gateway,
    array $aVpnGateways,
    DBObject $memberNic,
    int $iForeignLanId,
    FixtureAddresses $addresses
): DBObject {
    $providerId = $secondCloud->Get('org_id');
    [$backend, $balancer] = VerifyNetworkImpacts($secondCloud, $lan, $gateway, $aVpnGateways[1]);
    [$otherBalancer, $forward] = VerifyNlbRouting($balancer, $addresses);
    // Both managed types reuse the installed address classes and expose distinct rule types.
    if (
        !MetaModel::IsAbstract('CloudManagedLoadBalancer') || MetaModel::IsAbstract('CloudApplicationLoadBalancer')
        || MetaModel::GetAttributeDef('CloudApplicationLoadBalancer', 'rules_list')->GetLinkedClass() !== 'CloudApplicationLoadBalancerForwardingRule'
        || MetaModel::GetAttributeDef('CloudNetworkLoadBalancer', 'rules_list')->GetLinkedClass() !== 'CloudNetworkLoadBalancerForwardingRule'
        || MetaModel::IsValidAttCode('CloudClassicLoadBalancer', 'listener_lan_id')
    ) {
        throw new RuntimeException('Unexpected managed load balancer class hierarchy or rules.');
    }
    $alb = MetaModel::NewObject('CloudApplicationLoadBalancer');
    $alb->Set('name', 'Application ingress');
    $alb->Set('provider_resource_id', '319095a4-0362-43ac-a3bb-91c3c0e80102');
    foreach (['org_id', 'cloud_id', 'listener_lan_id', 'backend_lan_id'] as $field) {
        $alb->Set($field, $balancer->Get($field));
    }
    foreach (['listener_lan_id', 'backend_lan_id'] as $field) {
        foreach ([$alb, $balancer] as $owner) {
            $owner->Set($field, $iForeignLanId);
            if ($owner->CheckToWrite()[0]) {
                throw new RuntimeException(get_class($owner)." accepted a foreign VDC's $field.");
            }
            $owner->Set($field, $field === 'listener_lan_id' ? $lan->GetKey() : $backend->GetKey());
        }
    }
    $alb->DBInsert();
    $classicBalancer = MetaModel::NewObject('CloudClassicLoadBalancer');
    $classicBalancer->Set('name', 'Classic ingress');
    $classicBalancer->Set('org_id', $providerId);
    $classicBalancer->Set('cloud_id', $secondCloud->GetKey());
    $classicBalancer->Set('provider_resource_id', 'ff9e1d82-9e2b-4c96-8f8e-eb5d3c6909e3');
    $classicBalancer->DBInsert();
    foreach ([$lan, $gateway, $classicBalancer, $balancer, $alb, ...$aVpnGateways] as $resource) {
        foreach (['production', 'obsolete', 'production'] as $status) {
            $resource->Set('status', $status);
            $resource->DBUpdate();
            $resource->Reload();
            if ($resource->Get('status') !== $status || $resource->IsObsolete() !== ($status === 'obsolete')) {
                throw new RuntimeException('The native obsolescence flag must follow '.get_class($resource)." status $status.");
            }
        }
    }
    $membership = MetaModel::NewObject('lnkCloudClassicLoadBalancerToLogicalInterface');
    $membership->Set('load_balancer_id', $classicBalancer->GetKey());
    $membership->Set('logicalinterface_id', $memberNic->GetKey());
    $membership->DBInsert();
    $memberNic->Reload();
    if (LinkedIds($memberNic, 'classic_load_balancers_list', 'load_balancer_id') !== [(string) $classicBalancer->GetKey()]) {
        throw new RuntimeException('The NIC must retain its reverse list of classic load balancers.');
    }
    $secondCloud->Reload();
    $expectedResources = [
        $lan->GetKey() => 'CloudLan', $backend->GetKey() => 'CloudLan', $gateway->GetKey() => 'CloudNatGateway',
        $aVpnGateways[1]->GetKey() => 'CloudWireGuardGateway', $balancer->GetKey() => 'CloudNetworkLoadBalancer',
        $otherBalancer->GetKey() => 'CloudNetworkLoadBalancer', $alb->GetKey() => 'CloudApplicationLoadBalancer',
        $classicBalancer->GetKey() => 'CloudClassicLoadBalancer',
    ];
    $actualResources = $secondCloud->Get('cloud_network_resources_list')->GetColumnAsArray('finalclass');
    ksort($actualResources);
    ksort($expectedResources);
    if ($actualResources !== $expectedResources) {
        throw new RuntimeException('The Cloud must show exactly its LANs, gateways and load balancers with their concrete classes.');
    }
    AssertNetworkNeighbours($alb, false, [$secondCloud, $lan, $backend]);
    foreach ([$secondCloud, $lan, $backend] as $parent) {
        AssertImpactNeighbours($parent, true, 'CloudApplicationLoadBalancer', [$alb]);
    }
    foreach (['Listener', 'Backend'] as $role) {
        $class = 'CloudNetworkLoadBalancer'.$role.'Address';
        $tab = strtolower($role).'_addresses_list';
        $assignment = MetaModel::NewObject($class);
        $assignment->Set('load_balancer_id', $alb->GetKey());
        $assignment->Set($addresses->sField, $addresses->Value('192.0.2.10'));
        $assignment->DBInsert();
        $alb->Reload();
        $stored = $alb->Get($tab)->Fetch();
        if (
            !$stored || $alb->Get($tab)->Count() !== 1
            || (string) $stored->GetKey() !== (string) $assignment->GetKey() || (string) $stored->Get($addresses->sField) !== (string) $addresses->Value('192.0.2.10')
            || MetaModel::IsValidAttCode($class, $addresses->bHasBridge ? 'address' : 'ipaddress_id')
        ) {
            throw new RuntimeException("The ALB $tab must expose exactly its own assignment in the installed representation.");
        }
        if ($role === 'Listener') {
            $rule = MetaModel::GetObject('CloudNetworkLoadBalancerForwardingRule', $forward->GetKey());
            $rule->Set('listener_address_id', $assignment->GetKey());
            if ($rule->CheckToWrite()[0]) {
                throw new RuntimeException('A network forwarding rule accepted a listener owned by an application load balancer.');
            }
        }
    }
    echo "Shared managed load balancer LANs, addresses and impact relations passed.\n";
    return $alb;
}
