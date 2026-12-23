<?php

/**
 * Validate the configuration of an ordered application load balancer HTTP rule.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Model;

use cmdbAbstractObject;
use Combodo\iTop\Service\Events\EventData;
use Dict;

/**
 * Validation of ordered HTTP routing actions.
 *
 * Responsibilities:
 *  - Require a positive rule position.
 *  - Validate target group, redirect location and status code against the selected action.
 *
 * Notes:
 *  - A redirect needs a location and a supported redirect code. A forward action needs a target group.
 *
 * @since 0.4.0
 */
class _CloudApplicationLoadBalancerHttpRule extends cmdbAbstractObject
{
    /**
     * Validate the rule position and the fields allowed for its HTTP action.
     *
     * Forwarding requires a target group. A redirect requires a location and redirect code.
     * A static response requires a status code from 200 through 599.
     *
     * @param EventData $event iTop write-check event. The handler reads the pending values from this object.
     * @return void
     */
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
