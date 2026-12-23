<?php

/**
 * Exercise gateway identity, compatible tunnel or peer ownership and protocol settings.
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
 * Create an IPsec and WireGuard gateway in separate Clouds and verify their connections.
 *
 * @return non-empty-list<\CloudIpsecGateway|\CloudWireGuardGateway> Gateways in the first and second Cloud respectively.
 * @throws \RuntimeException If a required fixture or installed model assertion fails.
 */
function VerifyVpnGateways(DBObject $cloud, DBObject $secondCloud): array
{
    $providerId = $cloud->Get('org_id');
    $vpnGateways = [];
    foreach ([[$cloud, 'CloudIpsecGateway'], [$secondCloud, 'CloudWireGuardGateway']] as [$parent, $vpnClass]) {
        $vpn = MetaModel::NewObject($vpnClass);
        $vpn->Set('cloud_id', $parent->GetKey());
        $vpn->Set('org_id', $providerId);
        $vpn->Set('name', 'VPN identity fixture');
        $vpn->Set('provider_resource_id', 'vpn-1');
        $vpn->DBInsert();
        $vpnGateways[] = $vpn;
    }
    foreach (['CloudIpsecGateway', 'CloudWireGuardGateway'] as $vpnClass) {
        $duplicateVpn = MetaModel::NewObject($vpnClass);
        $duplicateVpn->Set('cloud_id', $cloud->GetKey());
        $duplicateVpn->Set('org_id', $providerId);
        $duplicateVpn->Set('name', 'Different gateway name');
        $duplicateVpn->Set('provider_resource_id', 'vpn-1');
        if ($duplicateVpn->CheckToWrite()[0] || MetaModel::GetReconcKeys($vpnClass) !== ['cloud_id', 'provider_resource_id']) {
            throw new RuntimeException("Expected a unique Cloud and provider resource ID across VPN classes for $vpnClass.");
        }
    }
    if (
        !MetaModel::IsAbstract('CloudVpnGateway') || MetaModel::IsValidAttCode('CloudIpsecGateway', 'interface_addresses_list')
        || MetaModel::IsValidAttCode('CloudIpsecGateway', 'listen_port') || MetaModel::IsValidAttCode('CloudWireGuardGateway', 'ike_version')
        || MetaModel::GetAttributeDef('CloudVpnGatewayInterfaceAddress', 'vpn_gateway_id')->GetTargetClass() !== 'CloudWireGuardGateway'
    ) {
        throw new RuntimeException('Unexpected VPN subtype fields or WireGuard interface target.');
    }

    foreach (['CloudIpsecTunnel', 'CloudWireGuardPeer'] as $index => $connectionClass) {
        $owningGateway = $vpnGateways[$index];
        $otherVpnGateway = $vpnGateways[1 - $index];
        $connection = MetaModel::NewObject($connectionClass);
        $connection->Set('name', 'Branch office');
        $connection->Set('provider_resource_id', '551be47c-6e8d-4c79-8b16-0672160fcc7b');
        $connection->Set('remote_cidrs', '198.51.100.0/24');
        $connection->Set('vpn_gateway_id', $otherVpnGateway->GetKey());
        if ($connection->CheckToWrite()[0]) {
            throw new RuntimeException("$connectionClass accepted a gateway of the wrong protocol.");
        }

        $connection->Set('vpn_gateway_id', $owningGateway->GetKey());
        if ($connectionClass === 'CloudIpsecTunnel') {
            $connection->Set('local_cidrs', '192.0.2.0/24');
        } else {
            $connection->Set('endpoint_port', 65536);
            if ($connection->CheckToWrite()[0]) {
                throw new RuntimeException('WireGuard peer accepted an out-of-range endpoint port.');
            }
            $connection->Set('endpoint_port', null);
        }
        $connection->DBInsert();
        $owningGateway->Reload();
        if (LinkedIds($owningGateway, 'connections_list') !== [(string) $connection->GetKey()]) {
            throw new RuntimeException("Unexpected connections on the $connectionClass gateway.");
        }
        AssertDirectImpact($owningGateway, $connection);
    }
    return $vpnGateways;
}
