<?php

/**
 * Validate the endpoint and configured weight of a load balancer target.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Model;

use Combodo\iTop\Service\Events\EventData;
use cmdbAbstractObject;
use Dict;

/**
 * Endpoint validation for managed load balancer targets.
 *
 * Responsibilities:
 *  - Check the target port and traffic weight.
 *  - Require a canonical IPv4 or IPv6 literal when the target uses a literal address.
 *
 * Notes:
 *  - Ports start at 1. Weights include zero and can reach 256.
 *
 * @since 0.4.0
 */
abstract class LoadBalancerTarget extends cmdbAbstractObject
{
    /**
     * Check that the target port is 1 through 65535 and the traffic weight is 0 through 256.
     *
     * Record an invalid value as a write-check issue on this target.
     *
     * @param EventData $event iTop write-check event. The handler reads the pending values from this object.
     * @return void
     */
    public function CheckTargetEndpoint(EventData $event): void
    {
        $port = (int) $this->Get('port');
        $weight = (int) $this->Get('weight');
        if ($port < 1 || $port > 65535 || $weight < 0 || $weight > 256) {
            $this->AddCheckIssue(Dict::S('Class:'.get_class($this).'/Check:InvalidEndpoint'));
        }
    }

    /**
     * Check that the target address is a valid IPv4 or IPv6 host in canonical form.
     *
     * The TeemIP bridge uses an address reference and removes this literal-address check.
     *
     * @param EventData $event iTop write-check event. The handler reads the pending values from this object.
     * @return void
     */
    public function CheckTargetLiteral(EventData $event): void
    {
        $address = (string) $this->Get('address');
        $packed = filter_var($address, FILTER_VALIDATE_IP) === false ? false : inet_pton($address);
        if ($packed === false || inet_ntop($packed) !== $address) {
            $this->AddCheckIssue(Dict::S('Class:'.get_class($this).'/Check:InvalidAddress'));
        }
    }
}
