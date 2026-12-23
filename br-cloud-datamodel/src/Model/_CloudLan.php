<?php

/**
 * Validate LAN ownership when its Cloud changes.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Model;

use Combodo\iTop\Service\Events\EventData;
use CloudNetworkResource;
use DBObjectSearch;
use DBObjectSet;
use Dict;

/**
 * Cloud reassignment checks for a LAN used by managed load balancers.
 *
 * Responsibilities:
 *  - Check whether a Cloud reassignment would separate a LAN from a balancer using it.
 *
 * Notes:
 *  - Both listener and backend LAN references participate in the check.
 *
 * @since 0.4.0
 */
class _CloudLan extends CloudNetworkResource
{
    /**
     * Check whether moving this LAN would separate a managed load balancer from its listener or backend LAN.
     *
     * Only an existing LAN whose Cloud changes needs the reference lookup.
     *
     * @param EventData $event iTop write-check event. The handler reads the pending values from this object.
     * @return void
     * @throws \OQLException If iTop cannot parse the dependent-object query.
     */
    public function CheckLoadBalancerCloud(EventData $event): void
    {
        if ($this->GetKey() <= 0 || (int) $this->GetOriginal('cloud_id') === (int) $this->Get('cloud_id')) {
            return;
        }
        $search = DBObjectSearch::FromOQL(
            'SELECT CloudManagedLoadBalancer WHERE cloud_id != :cloud'
            .' AND (listener_lan_id = :lan OR backend_lan_id = :lan)'
        );
        $search->AllowAllData();
        $balancers = new DBObjectSet($search, [], ['cloud' => $this->Get('cloud_id'), 'lan' => $this->GetKey()]);
        if ($balancers->Count() > 0) {
            $this->AddCheckIssue(Dict::S('Class:CloudLan/Check:LoadBalancerInCloud'));
        }
    }
}
