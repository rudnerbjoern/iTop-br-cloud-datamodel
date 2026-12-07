<?php

namespace BR\Cloud\Datamodel\Model;

use Combodo\iTop\Service\Events\EventData;
use cmdbAbstractObject;
use Dict;
use MetaModel;

/** Validate a forwarding rule's listener assignment and port. */
class _CloudNetworkLoadBalancerForwardingRule extends cmdbAbstractObject
{
    /** Validate the listener port and its assignment to the owning load balancer. */
    public function CheckForwardingRule(EventData $event)
    {
        $port = (int) $this->Get('listener_port');
        if ($port < 1 || $port > 65535) {
            $this->AddCheckIssue(Dict::S('Class:CloudNetworkLoadBalancerForwardingRule/Check:InvalidPort'));
        }
        $id = (int) $this->Get('listener_address_id');
        $listener = $id > 0 ? MetaModel::GetObject('CloudNetworkLoadBalancerListenerAddress', $id, false, true) : null;
        if ($listener !== null && (int) $listener->Get('load_balancer_id') !== (int) $this->Get('load_balancer_id')) {
            $this->AddCheckIssue(Dict::S('Class:CloudNetworkLoadBalancerForwardingRule/Check:ListenerOnBalancer'));
        }
    }
}
