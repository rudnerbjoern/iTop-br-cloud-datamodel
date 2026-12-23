<?php

/**
 * Bind shared write checks to application load balancer forwarding rules.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Model;

require_once __DIR__.'/LoadBalancerForwardingRule.php';

/**
 * Apply the shared validation to application load balancer forwarding rules.
 *
 * @since 0.4.0
 */
class _CloudApplicationLoadBalancerForwardingRule extends LoadBalancerForwardingRule
{
}
