<?php

/**
 * Validate NAT rule configuration and address ownership.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Model;

use Combodo\iTop\Service\Events\EventData;
use cmdbAbstractObject;
use Dict;
use MetaModel;

/**
 * Validation of NAT translation rules.
 *
 * Responsibilities:
 *  - Validate the address family and prefix length of each network filter.
 *  - Check port bounds and verify that the public address belongs to the rule's gateway.
 *
 * Notes:
 *  - ICMP rules must leave both destination port bounds unset.
 *
 * @since 0.4.0
 */
class _CloudNatGatewayRule extends cmdbAbstractObject
{
    /**
     * Validate the NAT rule's optional CIDRs, destination port bounds and public address assignment.
     *
     * ICMP disallows port bounds. For other protocols, either bound may be omitted.
     * When both are set, the start must be less than or equal to the end.
     *
     * @param EventData $event iTop write-check event. The handler reads the pending values from this object.
     * @return void
     */
    public function CheckNatRule(EventData $event): void
    {
        foreach (['source_cidr', 'destination_cidr'] as $field) {
            $cidr = (string) $this->Get($field);
            if ($cidr === '') {
                continue;
            }
            [$ip, $prefix] = array_pad(explode('/', $cidr, 2), 2, '');
            if (
                filter_var($ip, FILTER_VALIDATE_IP) === false
                || !preg_match('/^(0|[1-9][0-9]{0,2})$/D', $prefix)
                || (int) $prefix > (str_contains($ip, ':') ? 128 : 32)
            ) {
                $label = MetaModel::GetAttributeDef('CloudNatGatewayRule', $field)->GetLabel();
                $this->AddCheckIssue(Dict::Format('Class:CloudNatGatewayRule/Check:InvalidCidr', $label));
            }
        }

        $start = $this->Get('destination_port_start');
        $end = $this->Get('destination_port_end');
        if (
            ($start !== null && ($start < 0 || $start > 65535))
            || ($end !== null && ($end < 0 || $end > 65535))
            || ($start !== null && $end !== null && $start > $end)
        ) {
            $this->AddCheckIssue(Dict::S('Class:CloudNatGatewayRule/Check:InvalidPorts'));
        }
        if ($this->Get('protocol') === 'icmp' && ($start !== null || $end !== null)) {
            $this->AddCheckIssue(Dict::S('Class:CloudNatGatewayRule/Check:IcmpPorts'));
        }

        $addressId = (int) $this->Get('public_address_id');
        if ($addressId > 0) {
            $address = MetaModel::GetObject('CloudNatGatewayPublicAddress', $addressId, false, true);
            if ($address !== null && (int) $address->Get('nat_gateway_id') !== (int) $this->Get('nat_gateway_id')) {
                $this->AddCheckIssue(Dict::S('Class:CloudNatGatewayRule/Check:PublicAddressOnGateway'));
            }
        }
    }
}
