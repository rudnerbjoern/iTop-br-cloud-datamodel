<?php

namespace BR\Cloud\Datamodel\Model;

use Combodo\iTop\Service\Events\EventData;
use cmdbAbstractObject;
use Dict;

/** Validate the endpoint and configured weight of a load balancer target. */
class _CloudLoadBalancerTarget extends cmdbAbstractObject
{
    /** Validate the target port and traffic weight. */
    public function CheckTargetEndpoint(EventData $event)
    {
        $port = (int) $this->Get('port');
        $weight = (int) $this->Get('weight');
        if ($port < 1 || $port > 65535 || $weight < 0 || $weight > 256) {
            $this->AddCheckIssue(Dict::S('Class:' . get_class($this) . '/Check:InvalidEndpoint'));
        }
    }

    /** Require one canonical host address for each literal target identity. */
    public function CheckTargetLiteral(EventData $event)
    {
        $address = (string) $this->Get('address');
        if (filter_var($address, FILTER_VALIDATE_IP) === false || inet_ntop(inet_pton($address)) !== $address) {
            $this->AddCheckIssue(Dict::S('Class:' . get_class($this) . '/Check:InvalidAddress'));
        }
    }
}
