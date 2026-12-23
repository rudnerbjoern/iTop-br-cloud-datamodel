<?php

/**
 * Supply the same test addresses as literal hosts or native IPAM keys.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

/**
 * Address values shared by gateway, load balancer, database and storage scenarios.
 * Bare accepts IPv6 literals; Bridge needs an installed IPv6 address object.
 *
 * @since 0.4.0
 */
final class FixtureAddresses
{
    public readonly string $sField;
    public readonly string $sSecondHost;

    /** @param array<string,int|string> $aHostIds TeemIP keys indexed by literal address; empty on Bare. */
    public function __construct(public readonly bool $bHasBridge, bool $bHasIpv6, private array $aHostIds)
    {
        $this->sField = $bHasBridge ? 'ipaddress_id' : 'address';
        $this->sSecondHost = (!$bHasBridge || $bHasIpv6) ? '2001:db8:abcd:1200::11' : '192.0.2.12';
    }

    /** Return the literal or TeemIP key accepted by the installed model for this host. */
    public function Value(string $sHost): int|string
    {
        return $this->bHasBridge ? $this->aHostIds[$sHost] : $sHost;
    }

    /** Return a routable IPv6 fixture in profiles that support IPv6 targets. */
    public function Ipv6Target(): int|string|null
    {
        return $this->bHasBridge ? ($this->aHostIds['2001:db8:abcd:1200::11'] ?? null) : '2001:db8::27';
    }
}
