<?php

namespace BR\Cloud\Datamodel\Model;

use Combodo\iTop\Service\Events\EventData;
use CloudNetworkResource;
use Dict;
use MetaModel;

/** Validate the load balancer's LAN assignments. */
class _CloudNetworkLoadBalancer extends CloudNetworkResource
{
    /** Require listener and backend LANs to belong to the load balancer's Cloud. */
    public function CheckLoadBalancerLans(EventData $event)
    {
        $cloudId = (int) $this->Get('cloud_id');
        foreach (['listener_lan_id', 'backend_lan_id'] as $role) {
            $lanId = (int) $this->Get($role);
            $lan = $lanId > 0 ? MetaModel::GetObject('CloudLan', $lanId, false, true) : null;
            if ($lan !== null && (int) $lan->Get('cloud_id') !== $cloudId) {
                $this->AddCheckIssue(Dict::S('Class:CloudNetworkLoadBalancer/Check:LansInCloud'));
                return;
            }
        }
    }
}
