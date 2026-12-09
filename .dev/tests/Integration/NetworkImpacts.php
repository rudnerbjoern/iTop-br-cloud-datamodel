<?php

/**
 * Verify the shared impact graph across LANs, gateways and managed load balancers.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use DBObject;
use MetaModel;

/**
 * Prepare the backend LAN and balancer and compare impact traversal in both directions.
 *
 * @return array{0:\CloudLan,1:\CloudNetworkLoadBalancer} Backend LAN and the balancer attached to it.
 */
function verifyNetworkImpacts(DBObject $secondCloud, DBObject $lan, DBObject $gateway, DBObject $vpn): array
{
    $providerId = $secondCloud->Get('org_id');
    $backend = MetaModel::NewObject('CloudLan');
    $backend->Set('name', 'Private backend');
    $backend->Set('cloud_id', $secondCloud->GetKey());
    $backend->Set('org_id', $providerId);
    $backend->Set('provider_resource_id', '2');
    $backend->Set('public', false);
    $backend->DBInsert();
    $balancer = MetaModel::NewObject('CloudNetworkLoadBalancer');
    $balancer->Set('name', 'Test ingress');
    $balancer->Set('org_id', $providerId);
    $balancer->Set('cloud_id', $secondCloud->GetKey());
    $balancer->Set('provider_resource_id', '390b2184-40ed-46ae-a984-09251ec97a63');
    $balancer->Set('listener_lan_id', $lan->GetKey());
    $balancer->Set('backend_lan_id', $backend->GetKey());
    $balancer->DBInsert();
    assertNetworkNeighbours($vpn, false, [$secondCloud]);
    $vpnAttachment = MetaModel::NewObject('CloudVpnGatewayLan');
    $vpnAttachment->Set('vpn_gateway_id', $vpn->GetKey());
    $vpnAttachment->Set('cloud_lan_id', $backend->GetKey());
    $vpnAttachment->DBInsert();
    assertNetworkNeighbours($secondCloud, true, [$lan, $backend, $gateway, $balancer, $vpn]);
    assertNetworkNeighbours($lan, true, [$gateway, $balancer]);
    assertNetworkNeighbours($backend, true, [$balancer, $vpn]);
    assertNetworkNeighbours($gateway, false, [$secondCloud, $lan]);
    assertNetworkNeighbours($balancer, false, [$secondCloud, $lan, $backend]);
    assertNetworkNeighbours($vpn, false, [$secondCloud, $backend]);
    echo "Cloud and LAN impact graph passed in both directions.\n";
    return [$backend, $balancer];
}
