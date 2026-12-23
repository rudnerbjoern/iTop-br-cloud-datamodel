<?php

/**
 * Bind shared write checks to network load balancer rule targets.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Model;

require_once __DIR__.'/LoadBalancerTarget.php';

/**
 * Apply the shared validation to network load balancer rule targets.
 *
 * @since 0.4.0
 */
class _CloudNetworkLoadBalancerRuleTarget extends LoadBalancerTarget
{
}
