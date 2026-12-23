<?php

/**
 * Exercise managed database engines, schemas, LAN placement and host addresses.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use DBObject;
use MetaModel;
use RuntimeException;

/** Verify native DBServer and DatabaseSchema relations and independent LAN and host address ownership. */
/**
 * @param array{int, int} $aSameNumberLanIds
 * @throws \RuntimeException If a required fixture or installed model assertion fails.
 */
function VerifyDatabaseServices(
    DBObject $cloud,
    DBObject $vm,
    array $aSameNumberLanIds,
    FixtureAddresses $addresses
): void {
    $providerId = $cloud->Get('org_id');
    $service = MetaModel::NewObject('CloudDatabaseService');
    $service->Set('name', 'Example reporting service');
    $service->Set('org_id', $providerId);
    $service->Set('provider_id', $providerId);
    $service->Set('provider_resource_id', '6f10483f-2afa-4ff5-8e53-8ac314389143');
    $service->Set('engine', 'MariaDB');
    $service->Set('dns_name', 'reporting-db.example.org');
    $service->DBInsert();
    $service->Reload();
    if ($service->Get('dns_name') !== 'reporting-db.example.org') {
        throw new RuntimeException('The managed database service must retain its DNS name.');
    }

    $server = MetaModel::NewObject('DBServer');
    foreach (
        [[$server, true, true], [MetaModel::NewObject('Middleware'), false, true],
        [MetaModel::NewObject('ContainerApplication'), false, false]] as [$software, $allowsService, $allowsVm]
    ) {
        $systemIds = MetaModel::GetAttributeDef(get_class($software), 'system_id')
            ->GetAllowedValuesAsObjectSet(['this' => $software])->GetColumnAsArray('id');
        $systemIds = array_map('intval', $systemIds);
        if (
            in_array((int) $service->GetKey(), $systemIds, true) !== $allowsService
            || in_array((int) $vm->GetKey(), $systemIds, true) !== $allowsVm
            || in_array((int) $cloud->GetKey(), $systemIds, true)
        ) {
            throw new RuntimeException('Unexpected host choices for '.get_class($software).'.');
        }
    }
    $server->Set('name', 'Example reporting engine');
    $server->Set('org_id', $providerId);
    $server->Set('system_id', $service->GetKey());
    $server->DBInsert();
    $schema = MetaModel::NewObject('DatabaseSchema');
    $schema->Set('name', 'reporting');
    $schema->Set('org_id', $providerId);
    $schema->Set('dbserver_id', $server->GetKey());
    $schema->DBInsert();

    foreach ([[$service, 'softwares_list', $server], [$server, 'dbschema_list', $schema]] as [$host, $tab, $child]) {
        $host->Reload();
        $children = $host->Get($tab);
        if ($children->Count() !== 1 || (int) $children->Fetch()->GetKey() !== (int) $child->GetKey()) {
            throw new RuntimeException("The native $tab relationship must list the assigned ".get_class($child).'.');
        }
        AssertDirectImpact($host, $child);
    }
    echo "Managed database host choices, engine, schema and impact relationships passed.\n";

    $secondService = MetaModel::NewObject('CloudDatabaseService');
    $secondService->Set('name', 'Example backup catalog');
    $secondService->Set('org_id', $providerId);
    $secondService->Set('provider_id', $providerId);
    $secondService->Set('provider_resource_id', 'b9565245-2bcf-47ff-901d-193230f0ee01');
    $secondService->Set('engine', 'PostgreSQL');
    $secondService->DBInsert();
    $lanAttribute = MetaModel::GetAttributeDef('CloudDatabaseService', 'cloud_lan_id');
    $addressAttribute = MetaModel::GetAttributeDef('CloudDatabaseService', $addresses->sField);
    if (
        !$lanAttribute->IsNull($secondService->Get('cloud_lan_id'))
        || !$addressAttribute->IsNull($secondService->Get($addresses->sField))
    ) {
        throw new RuntimeException('A service must allow an unknown LAN and host address.');
    }

    // Both VDCs use the same provider LAN number. Follow the selected CloudLan CI.
    [$firstLan, $secondLan] = array_map(
        /**
         * Load one of the LAN fixtures used to verify VDC-scoped database service placement.
         *
         * @param int $id Persistent CloudLan ID from the fixture set.
         * @return \CloudLan The requested LAN.
         * @throws \CoreException If the required LAN cannot be found.
         * @throws \ArchivedObjectException If the LAN is archived and archive mode is disabled.
         */
        static fn (int $id) => MetaModel::GetObject('CloudLan', $id),
        $aSameNumberLanIds
    );
    $service->Set('cloud_lan_id', $firstLan->GetKey());
    $service->DBUpdate();
    $secondService->Set('cloud_lan_id', $secondLan->GetKey());
    $secondService->DBUpdate();
    foreach ([[$firstLan, $service], [$secondLan, $secondService]] as [$network, $database]) {
        $network->Reload();
        $members = $network->Get('database_services_list')->GetColumnAsArray('id', false);
        $down = MetaModel::GetRelatedObjectsDown('impacts', [$network], 1)->GetObjectsByClass()['CloudDatabaseService'] ?? [];
        $up = MetaModel::GetRelatedObjectsUp('impacts', [$database], 1)->GetObjectsByClass()['CloudLan'] ?? [];
        if (
            array_map('intval', $members) !== [(int) $database->GetKey()]
            || count($down) !== 1 || (string) $down[0]->GetKey() !== (string) $database->GetKey()
            || count($up) !== 1 || (string) $up[0]->GetKey() !== (string) $network->GetKey()
        ) {
            throw new RuntimeException('The LAN tab and impact relations must follow the direct service LAN reference.');
        }
    }
    $service->Set('cloud_lan_id', $secondLan->GetKey());
    $service->DBUpdate();
    $firstLan->Reload();
    $secondLan->Reload();
    if ($firstLan->Get('database_services_list')->Count() !== 0 || $secondLan->Get('database_services_list')->Count() !== 2) {
        throw new RuntimeException('Reassigning the LAN must move the service between the native reverse lists.');
    }
    echo "Database service LAN reference, reverse list and impact relationships passed.\n";

    $hostA = '198.51.100.27';
    if ($addresses->bHasBridge) {
        $addressOwner = MetaModel::NewObject('Organization');
        $addressOwner->Set('name', 'Example IPAM organization');
        $addressOwner->DBInsert();
        $sharedAddress = MetaModel::NewObject('IPv4Address');
        $sharedAddress->Set('org_id', $addressOwner->GetKey());
        $sharedAddress->Set('ip', $hostA);
        $sharedAddress->DBInsert();
        $hostA = $sharedAddress->GetKey();
        $picker = $addressAttribute->GetAllowedValuesAsObjectSet(['this' => $service]);
        if (!in_array((int) $hostA, array_map('intval', $picker->GetColumnAsArray('id')), true)) {
            throw new RuntimeException('An accessible IP address in another IPAM organization must be selectable.');
        }
    }
    $hostB = $addresses->Value($addresses->sSecondHost);
    foreach (
        [[$secondService, $hostA], [$service, $hostA], [$service, $hostB],
        [$service, $addressAttribute->GetNullValue()]] as [$database, $host]
    ) {
        $database->Set($addresses->sField, $host);
        $database->DBUpdate();
        $database->Reload();
        if (
            (string) $database->Get($addresses->sField) !== (string) $host
            || (string) $database->Get('cloud_lan_id') !== (string) $secondLan->GetKey()
        ) {
            throw new RuntimeException('Changing the service host address must preserve its LAN.');
        }
    }
    $secondService->Reload();
    if (
        (string) $secondService->Get($addresses->sField) !== (string) $hostA
        || ($addresses->bHasBridge && (MetaModel::GetObject('IPAddress', $hostA, false) === null
            || MetaModel::GetObject('IPAddress', $hostB, false) === null))
    ) {
        throw new RuntimeException('Clearing a service address must preserve independent uses and IPAM hosts.');
    }
    echo "Database service address changes and independent IP ownership passed.\n";
}
