<?php

/**
 * Validate the load balancer's LAN assignments.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Model;

use Combodo\iTop\Service\Events\EventData;
use CloudNetworkResource;
use Dict;
use MetaModel;

/**
 * LAN ownership checks shared by managed load balancers.
 *
 * Responsibilities:
 *  - Validate both the listener LAN and the backend LAN against the owning Cloud.
 *
 * Notes:
 *  - Each populated LAN reference is checked independently.
 *
 * @since 0.4.0
 */
class _CloudManagedLoadBalancer extends CloudNetworkResource
{
    /**
     * Check that the selected listener and backend LANs belong to the balancer's Cloud.
     *
     * Report the first cross-Cloud assignment as a write-check issue.
     *
     * @param EventData $event iTop write-check event. The handler reads the pending values from this object.
     * @return void
     */
    public function CheckLoadBalancerLans(EventData $event): void
    {
        $cloudId = (int) $this->Get('cloud_id');
        foreach (['listener_lan_id', 'backend_lan_id'] as $role) {
            $lanId = (int) $this->Get($role);
            $lan = $lanId > 0 ? MetaModel::GetObject('CloudLan', $lanId, false, true) : null;
            if ($lan !== null && (int) $lan->Get('cloud_id') !== $cloudId) {
                $this->AddCheckIssue(Dict::S('Class:CloudManagedLoadBalancer/Check:LansInCloud'));
                return;
            }
        }
    }
}
