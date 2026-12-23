<?php

/**
 * Connect the Frankfurt transit LAN to its existing synthetic TeemIP subnet on the local preview.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

$root = realpath('/var/www/html') ?: throw new RuntimeException('Missing preview application.');
require $root.'/approot.inc.php';
require_once $root.'/application/startup.inc.php';

if (
    PHP_SAPI !== 'cli' || MetaModel::GetConfig()->Get('db_name') !== 'itop_cloud_preview'
    || MetaModel::GetConfig()->Get('app_root_url') !== 'http://localhost:8081/'
) {
    throw new RuntimeException('Unexpected preview installation.');
}

/**
 * Fetch the single existing preview fixture selected by an OQL query.
 *
 * @param string $sQuery OQL selecting the expected fixture.
 * @return DBObject The matching persistent object.
 * @throws RuntimeException If the query selects zero or multiple objects.
 * @throws OQLException If iTop cannot parse the query.
 */
function SubnetPreviewObject(string $sQuery): DBObject
{
    $set = new DBObjectSet(DBObjectSearch::FromOQL($sQuery));
    if ($set->Count() !== 1) {
        throw new RuntimeException('Expected exactly one Frankfurt transit fixture object.');
    }
    return $set->Fetch() ?: throw new RuntimeException('Cannot load the selected subnet object.');
}

$lan = SubnetPreviewObject("SELECT CloudLan AS l JOIN Cloud AS c ON l.cloud_id = c.id"
    ." JOIN Organization AS o ON c.org_id = o.id WHERE o.code = 'CLOUD-DEMO'"
    ." AND c.provider_resource_id = '99464394-900c-461e-ad4c-3dc5804b4412' AND l.provider_resource_id = '7'");
$subnet = SubnetPreviewObject("SELECT IPv4Subnet AS s JOIN Organization AS o ON s.org_id = o.id"
    ." WHERE o.code = 'CLOUD-DEMO' AND s.name = 'Demo NAT transit subnet'");
$pair = ['cloudlan_id' => $lan->GetKey(), 'ipsubnet_id' => $subnet->GetKey()];
$links = new DBObjectSet(DBObjectSearch::FromOQL('SELECT lnkCloudLanToIPSubnet'
    .' WHERE cloudlan_id = :cloudlan_id AND ipsubnet_id = :ipsubnet_id'), [], $pair);
if ($links->Count() === 0) {
    $link = MetaModel::NewObject('lnkCloudLanToIPSubnet');
    foreach ($pair as $field => $id) {
        $link->Set($field, $id);
    }
    $link->DBInsert();
}
printf("Frankfurt preview: CloudLan %d, IPv4Subnet %d.\n", $lan->GetKey(), $subnet->GetKey());
