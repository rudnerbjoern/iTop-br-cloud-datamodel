<?php

/**
 * Validate the managed file storage cluster's network connection.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Storage\Model;

use Combodo\iTop\Service\Events\EventData;
use Dict;
use MetaModel;
use NAS;

/**
 * Cloud LAN validation for a managed file storage cluster.
 *
 * Responsibilities:
 *  - Compare the service LAN's owning Cloud with the file storage cluster's Cloud.
 *
 * Notes:
 *  - The LAN is optional. Validation runs when a LAN is selected.
 *
 * @since 0.4.0
 */
class _CloudNAS extends NAS
{
    /**
     * Check that the selected service LAN belongs to the NAS cluster's Cloud.
     *
     * An unset LAN is valid. A LAN in a different Cloud adds a write-check issue.
     *
     * @param EventData $event iTop write-check event. The handler reads the pending values from this object.
     * @return void
     */
    public function CheckServiceLanCloud(EventData $event): void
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
