<?php

/**
 * Validate ownership of listener addresses used by forwarding rules.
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
 * Ownership checks for listener addresses used by forwarding rules.
 *
 * Responsibilities:
 *  - Check application and network forwarding rules before allowing a listener address to change balancer.
 *
 * Notes:
 *  - Only an existing assignment whose owner changes needs the reference check.
 *
 * @since 0.4.0
 */
class _CloudNetworkLoadBalancerListenerAddress extends cmdbAbstractObject
{
    /**
     * Report a write-check issue if a forwarding rule still uses a listener address being moved.
     *
     * Both application and network load balancer rules are checked when the owner changes.
     *
     * @param EventData $event iTop write-check event. The handler reads the pending values from this object.
     * @return void
     * @throws \OQLException If iTop cannot parse the dependent-object query.
     */
    public function CheckForwardingRuleOnMove(EventData $event): void
    {
        if ($this->IsNew() || (int) $this->Get('load_balancer_id') === (int) $this->GetOriginal('load_balancer_id')) {
            return;
        }
        foreach (['CloudNetworkLoadBalancerForwardingRule', 'CloudApplicationLoadBalancerForwardingRule'] as $class) {
            $search = DBObjectSearch::FromOQL("SELECT $class WHERE listener_address_id = :id");
            $search->AllowAllData();
            $rules = new DBObjectSet($search, [], ['id' => $this->GetKey()]);
            if ($rules->Count() > 0) {
                $this->AddCheckIssue(Dict::S('Class:CloudNetworkLoadBalancerListenerAddress/Check:ListenerInUse'));
                return;
            }
        }
    }
}
