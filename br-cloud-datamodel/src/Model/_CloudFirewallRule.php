<?php

/**
 * Enforce exclusive ownership of cloud firewall rules.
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
 * Validate the owner selected for a firewall rule.
 *
 * Responsibilities:
 *  - Require exactly one security group or logical interface on each rule.
 *
 * Notes:
 *  - The same constraint applies to console changes and synchronization.
 *
 * @since 0.4.0
 */
class _CloudFirewallRule extends cmdbAbstractObject
{
    /**
     * Report a write issue when both owner keys are set or both are empty.
     *
     * @param EventData $event Native iTop write-check event.
     * @return void
     */
    public function CheckFirewallRuleOwner(EventData $event): void
    {
        $hasGroup = (int) $this->Get('security_group_id') > 0;
        $hasInterface = (int) $this->Get('logicalinterface_id') > 0;
        if ($hasGroup === $hasInterface) {
            $this->AddCheckIssue(Dict::S('Class:CloudFirewallRule/Check:Owner'));
        }
    }
}
