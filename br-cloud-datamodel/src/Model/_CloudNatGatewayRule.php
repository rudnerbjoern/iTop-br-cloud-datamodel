<?php

namespace BR\Cloud\Datamodel\Model;

use Combodo\iTop\Service\Events\EventData;
use cmdbAbstractObject;
use Dict;
use MetaModel;

/** Validate NAT rule configuration and address ownership. */
class _CloudNatGatewayRule extends cmdbAbstractObject
{
    /** Validate network filters, port bounds and the owner of the selected address. */
    public function CheckNatRule(EventData $event)
    {
        foreach (['source_cidr', 'destination_cidr'] as $field) {
            $cidr = (string) $this->Get($field);
            if ($cidr === '') {
                continue;
            }
            [$ip, $prefix] = array_pad(explode('/', $cidr, 2), 2, '');
            if (filter_var($ip, FILTER_VALIDATE_IP) === false
                || !preg_match('/^(0|[1-9][0-9]{0,2})$/D', $prefix)
                || (int) $prefix > (str_contains($ip, ':') ? 128 : 32)) {
                $this->AddCheckIssue(Dict::Format('Class:CloudNatGatewayRule/Check:InvalidCidr', MetaModel::GetAttributeDef('CloudNatGatewayRule', $field)->GetLabel()));
            }
        }

        $start = $this->Get('destination_port_start');
        $end = $this->Get('destination_port_end');
        if (($start !== null && ($start < 0 || $start > 65535))
            || ($end !== null && ($end < 0 || $end > 65535))
            || ($start !== null && $end !== null && $start > $end)) {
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
