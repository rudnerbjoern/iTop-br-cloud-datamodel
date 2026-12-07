<?php

namespace BR\Cloud\Datamodel\Model;

use Combodo\iTop\Service\Events\EventData;
use CloudNetworkResource;
use DBObjectSearch;
use DBObjectSet;
use Dict;

/** Validate LAN ownership when its Cloud changes. */
class _CloudLan extends CloudNetworkResource
{
    /** Keep LANs in the same Cloud as the load balancers that use them. */
    public function CheckLoadBalancerCloud(EventData $event)
    {
        if ($this->GetKey() <= 0 || (int) $this->GetOriginal('cloud_id') === (int) $this->Get('cloud_id')) {
            return;
        }
        $search = DBObjectSearch::FromOQL(
            'SELECT CloudNetworkLoadBalancer WHERE cloud_id != :cloud AND (listener_lan_id = :lan OR backend_lan_id = :lan)'
        );
        $search->AllowAllData();
        $balancers = new DBObjectSet($search, [], ['cloud' => $this->Get('cloud_id'), 'lan' => $this->GetKey()]);
        if ($balancers->Count() > 0) {
            $this->AddCheckIssue(Dict::S('Class:CloudLan/Check:LoadBalancerInCloud'));
        }
    }
}
