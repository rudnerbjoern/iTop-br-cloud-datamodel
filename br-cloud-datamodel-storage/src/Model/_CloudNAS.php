<?php

namespace BR\Cloud\Datamodel\Storage\Model;

use Combodo\iTop\Service\Events\EventData;
use Dict;
use MetaModel;
use NAS;

/** Validate the managed file storage cluster's network connection. */
class _CloudNAS extends NAS
{
    /** Require the connected LAN to belong to the cluster's Cloud. */
    public function CheckServiceLanCloud(EventData $event)
    {
        $lanId = (int) $this->Get('cloud_lan_id');
        if ($lanId <= 0) {
            return;
        }
        $lan = MetaModel::GetObject('CloudLan', $lanId, false, true);
        if ($lan !== null && (int) $lan->Get('cloud_id') !== (int) $this->Get('cloud_id')) {
            $this->AddCheckIssue(Dict::S('Class:CloudNAS/Check:LanInCloud'));
        }
    }
}
