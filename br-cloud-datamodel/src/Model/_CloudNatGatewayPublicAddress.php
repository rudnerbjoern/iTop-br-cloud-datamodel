<?php

/**
 * Validate gateway changes for addresses used by NAT rules.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Model;

use Combodo\iTop\Service\Events\EventData;
use cmdbAbstractObject;
use DBObjectSearch;
use DBObjectSet;
use Dict;

/**
 * Gateway reassignment checks for public NAT addresses.
 *
 * Responsibilities:
 *  - Check for rules that still reference a public address before it moves to another gateway.
 *
 * Notes:
 *  - The lookup runs only when an existing address changes gateway.
 *
 * @since 0.4.0
 */
class _CloudNatGatewayPublicAddress extends cmdbAbstractObject
{
    /**
     * Prevent a public address from moving to another NAT gateway while a rule still refers to it.
     *
     * New addresses and edits that keep the current gateway skip the rule lookup.
     *
     * @param EventData $event iTop write-check event. The handler reads the pending values from this object.
     * @return void
     * @throws \OQLException If iTop cannot parse the dependent-object query.
     */
    public function CheckNatRuleGatewayOnMove(EventData $event): void
    {
        if ($this->IsNew() || (int) $this->Get('nat_gateway_id') === (int) $this->GetOriginal('nat_gateway_id')) {
            return;
        }
        $search = DBObjectSearch::FromOQL('SELECT CloudNatGatewayRule WHERE public_address_id = :id');
        $rules = new DBObjectSet($search, [], ['id' => $this->GetKey()]);
        if ($rules->Count() > 0) {
            $this->AddCheckIssue(Dict::S('Class:CloudNatGatewayPublicAddress/Check:GatewayInUse'));
        }
    }
}
