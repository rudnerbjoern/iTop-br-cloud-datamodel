<?php

/**
 * Seed the managed database example in the dedicated local acceptance instance.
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
 * Find a preview object by its key or insert it using the supplied defaults.
 *
 * An existing MariaDB demo server with a recognized name is refreshed with the supplied
 * name and software. Its status is initialized only if the stored status is empty.
 *
 * @param string $sClass iTop class of the preview object.
 * @param array<string, int|string> $aKey Attribute values that together identify the object.
 * @param array<string, int|string> $aDefaults Initial values. Key attributes take precedence on insertion.
 * @return int Persistent ID of the existing or newly inserted object.
 * @throws RuntimeException If more than one object matches the key.
 * @throws CoreCannotSaveObjectException If iTop rejects insertion or update of the fixture.
 */
function DatabaseExample(string $sClass, array $aKey, array $aDefaults): int
{
    $search = new DBObjectSearch($sClass);
    foreach ($aKey as $field => $value) {
        $search->AddCondition($field, $value, '=');
    }
    $matches = new DBObjectSet($search);
    $matches->OptimizeColumnLoad([$matches->GetClassAlias() => []]);
    if ($matches->Count() > 1) {
        throw new RuntimeException("Ambiguous preview example for $sClass.");
    }
    if ($row = $matches->Fetch()) {
        if ($sClass === 'DBServer' && in_array($row->Get('name'), ['MariaDB', 'Frankfurt Demo MariaDB'], true)) {
            $row->Set('name', $aDefaults['name']);
            $row->Set('software_id', $aDefaults['software_id']);
            if (MetaModel::GetAttributeDef('DBServer', 'status')->IsNull($row->Get('status'))) {
                $row->Set('status', $aDefaults['status']);
            }
            if ($row->IsModified()) {
                $row->DBUpdate();
            }
        }
        return (int) $row->GetKey();
    }
    $row = MetaModel::NewObject($sClass);
    foreach ($aKey + $aDefaults as $field => $value) {
        $row->Set($field, $value);
    }
    $row->DBInsert();

    return (int) $row->GetKey();
}

$owner = DatabaseExample('Organization', ['code' => 'CLOUD-DEMO'], ['name' => 'Cloud Preview']);
$provider = DatabaseExample('Organization', ['name' => 'IONOS'], ['code' => 'IONOS']);
$location = DatabaseExample(
    'Location',
    ['org_id' => $provider, 'name' => 'de/fra'],
    ['city' => 'Frankfurt am Main', 'country' => 'Germany', 'status' => 'active']
);
$service = DatabaseExample('CloudDatabaseService', [
    'org_id' => $owner, 'provider_id' => $provider, 'engine' => 'MariaDB',
    'provider_resource_id' => 'f22b69e6-550f-4d4e-9fd8-ecd78d504dd7',
], [
    'name' => 'Frankfurt Demo Managed Database', 'location_id' => $location,
    'status' => 'production', 'move2production' => '2025-02-04', 'dns_name' => 'orders.mariadb.de-fra.example.org',
    'description' => 'Managed database service for the Frankfurt demo ordering application.',
]);
$software = DatabaseExample('Software', ['name' => 'MariaDB', 'version' => '11.4', 'vendor' => 'MariaDB', 'type' => 'DBServer'], []);
$engine = DatabaseExample('DBServer', ['system_id' => $service, 'org_id' => $owner], [
    'name' => 'MariaDB', 'status' => 'active', 'software_id' => $software, 'move2production' => '2025-02-04',
    'description' => 'Database engine hosted on the managed service.',
]);
$schema = DatabaseExample('DatabaseSchema', ['dbserver_id' => $engine, 'name' => 'demo_orders'], [
    'org_id' => $owner, 'move2production' => '2025-02-05',
    'description' => 'Manually documented logical database for the demo ordering application.',
]);

// Use the Frankfurt transit LAN seeded by the preview, scoped to its VDC and provider.
$transit = DBObjectSearch::FromOQL(
    'SELECT CloudLan AS lan JOIN Cloud AS vdc ON lan.cloud_id = vdc.id'
    .' WHERE vdc.provider_id = :provider AND vdc.provider_resource_id = :vdc AND lan.provider_resource_id = :lan',
    ['provider' => $provider, 'vdc' => '99464394-900c-461e-ad4c-3dc5804b4412', 'lan' => '7']
);
$matches = new DBObjectSet($transit);
if ($matches->Count() !== 1) {
    throw new RuntimeException('Expected one Frankfurt transit LAN. Refresh the Cloud preview examples first.');
}
$match = $matches->Fetch() ?: throw new RuntimeException('Cannot load the selected LAN.');
$lan = (int) $match->GetKey();
$database = MetaModel::GetObject('CloudDatabaseService', $service);
if (!$database->Get('cloud_lan_id')) {
    $database->Set('cloud_lan_id', $lan);
}
$addressField = MetaModel::IsValidAttCode('CloudDatabaseService', 'ipaddress_id') ? 'ipaddress_id' : 'address';
if (!$database->Get($addressField)) {
    $host = '10.77.7.44';
    $database->Set($addressField, $addressField === 'address'
        ? $host
        : DatabaseExample('IPv4Address', ['org_id' => $owner, 'ip' => $host], ['status' => 'allocated']));
}
if ($database->IsModified()) {
    $database->DBUpdate();
}
echo "CloudDatabaseService $service, DBServer $engine, DatabaseSchema $schema, CloudLan $lan.\n";
