<?php

/**
 * Check the selected gateway and optional peer port when saving a VPN connection.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Model;

use cmdbAbstractObject;
use Combodo\iTop\Service\Events\EventData;
use DBObjectSet;
use Dict;
use MetaModel;

/**
 * Validate the configuration of a VPN peer or tunnel.
 *
 * Responsibilities:
 *  - Apply the gateway selector's protocol restriction to writes from every entry point.
 *  - Validate the optional WireGuard endpoint port.
 *
 * Notes:
 *  - The gateway field declares the allowed protocol pairs in its native OQL filter.
 *
 * @since 0.4.0
 */
class _CloudVpnConnection extends cmdbAbstractObject
{
    /**
     * Report a gateway of the wrong protocol or an out-of-range WireGuard port.
     *
     * @param EventData $event iTop write-check event for the pending connection.
     * @return void
     * @throws \CoreException If iTop cannot evaluate the gateway filter.
     */
    public function CheckVpnConnection(EventData $event): void
    {
        $gatewayId = (int) $this->Get('vpn_gateway_id');
        if ($gatewayId > 0) {
            $filter = MetaModel::GetAttributeDef(get_class($this), 'vpn_gateway_id')->GetAllowedValuesAsFilter();
            $filter->AddCondition('id', $gatewayId, '=');
            $filter->AllowAllData();
            $gateways = new DBObjectSet($filter, [], $this->ToArgsForQuery());
            if ($gateways->Count() !== 1) {
                $this->AddCheckIssue(Dict::S('Class:CloudVpnConnection/Check:GatewayProtocol'));
            }
        }

        if ($this instanceof \CloudWireGuardPeer) {
            $port = $this->Get('endpoint_port');
            if ($port !== null && ($port < 1 || $port > 65535)) {
                $this->AddCheckIssue(Dict::S('Class:CloudWireGuardPeer/Check:EndpointPort'));
            }
        }
    }
}
