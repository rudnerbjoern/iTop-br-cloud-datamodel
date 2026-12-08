<?php

namespace BR\Cloud\Datamodel\Model;

use Combodo\iTop\Service\Events\EventData;
use cmdbAbstractObject;
use DBObjectSearch;
use DBObjectSet;
use Dict;

/** Validate ownership of listener addresses used by forwarding rules. */
class _CloudNetworkLoadBalancerListenerAddress extends cmdbAbstractObject
{
    /** Keep a listener assignment on its owner while a forwarding rule uses it. */
    public function CheckForwardingRuleOnMove(EventData $event)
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
