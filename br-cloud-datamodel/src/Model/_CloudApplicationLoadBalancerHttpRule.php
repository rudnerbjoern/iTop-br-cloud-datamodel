<?php

namespace BR\Cloud\Datamodel\Model;

use cmdbAbstractObject;
use Combodo\iTop\Service\Events\EventData;
use Dict;

/** Validate the configuration of an ordered application load balancer HTTP rule. */
class _CloudApplicationLoadBalancerHttpRule extends cmdbAbstractObject
{
    /** Ensure the rule has a positive position and the fields required by its action. */
    public function CheckHttpRule(EventData $event): void
    {
        if ((int) $this->Get('position') < 1) {
            $this->AddCheckIssue(Dict::S('Class:CloudApplicationLoadBalancerHttpRule/Check:InvalidPosition'));
        }

        $hasGroup = (int) $this->Get('target_group_id') > 0;
        $hasLocation = trim((string) $this->Get('redirect_location')) !== '';
        $code = $this->Get('status_code');
        $action = $this->Get('action');
        $valid = match ($action) {
            'forward' => $hasGroup && !$hasLocation && $code === null,
            'redirect' => !$hasGroup && $hasLocation && in_array((int) $code, [301, 302, 303, 307, 308], true),
            'static' => !$hasGroup && !$hasLocation && (int) $code >= 200 && (int) $code <= 599,
            default => false,
        };
        if (!$valid) {
            $this->AddCheckIssue(Dict::S('Class:CloudApplicationLoadBalancerHttpRule/Check:InvalidAction'));
        }
    }
}
