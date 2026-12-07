<?php

namespace BR\Cloud\Datamodel\Model;

use Combodo\iTop\Service\Events\EventData;
use cmdbAbstractObject;
use DBObjectSearch;
use DBObjectSet;
use Dict;

/** Validate gateway changes for addresses used by NAT rules. */
class _CloudNatGatewayPublicAddress extends cmdbAbstractObject
{
    /** Keep a translated address on its owning gateway while a NAT rule refers to it. */
    public function CheckNatRuleGatewayOnMove(EventData $event)
    {
        if ($this->IsNew() || (int) $this->Get('nat_gateway_id') === (int) $this->GetOriginal('nat_gateway_id')) {
            return;
        }
        $rules = new DBObjectSet(DBObjectSearch::FromOQL('SELECT CloudNatGatewayRule WHERE public_address_id = :id'), [], ['id' => $this->GetKey()]);
        if ($rules->Count() > 0) {
            $this->AddCheckIssue(Dict::S('Class:CloudNatGatewayPublicAddress/Check:GatewayInUse'));
        }
    }
}
