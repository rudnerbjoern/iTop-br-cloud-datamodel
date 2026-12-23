<?php

/**
 * Validate a forwarding rule's listener assignment and port.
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
 * Listener validation shared by managed load balancer forwarding rules.
 *
 * Responsibilities:
 *  - Check the listener port and verify that the selected address belongs to the rule's balancer.
 *
 * Notes:
 *  - Valid listener ports range from 1 to 65535.
 *
 * @since 0.4.0
 */
abstract class LoadBalancerForwardingRule extends cmdbAbstractObject
{
    /**
     * Validate the listener port and confirm that the selected listener address belongs to this balancer.
     *
     * Report an out-of-range port or an address owned by another balancer as a write-check issue.
     *
     * @param EventData $event iTop write-check event. The handler reads the pending values from this object.
     * @return void
     */
    public function CheckForwardingRule(EventData $event): void
    {
        $port = (int) $this->Get('listener_port');
        if ($port < 1 || $port > 65535) {
            $this->AddCheckIssue(Dict::S('Class:'.get_class($this).'/Check:InvalidPort'));
        }
        $id = (int) $this->Get('listener_address_id');
        $listener = $id > 0 ? MetaModel::GetObject('CloudNetworkLoadBalancerListenerAddress', $id, false, true) : null;
        if ($listener !== null && (int) $listener->Get('load_balancer_id') !== (int) $this->Get('load_balancer_id')) {
            $this->AddCheckIssue(Dict::S('Class:'.get_class($this).'/Check:ListenerOnBalancer'));
        }
    }
}
