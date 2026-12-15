<?php

/**
 * Verify database service fields, LAN membership and the address representation for each profile.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use RuntimeException;
use SimpleXMLElement;

/** Verify database service fields, LAN membership and the address representation for each profile. */
function VerifyDatabaseXml(SimpleXMLElement $base, SimpleXMLElement $model): void
{
    $cloudLan = $base->xpath("classes/class[@id='CloudLan']")[0];
    $service = $base->xpath("classes/class[@id='CloudDatabaseService' and parent='FunctionalCI']")[0];
    $dns = $service->xpath("fields/field[@id='dns_name']")[0] ?? null;
    if (
        $dns === null || (string) $dns->attributes('xsi', true)->type !== 'AttributeString'
        || (string) $dns->is_null_allowed !== 'true'
        || !$service->xpath("presentation/details//item[@id='col:col2']//item[@id='dns_name']")
        || !$service->xpath("presentation/search//item[@id='dns_name']")
        || !$service->xpath("presentation/summary//item[@id='dns_name']")
    ) {
        throw new RuntimeException('The managed database service must expose its optional DNS name.');
    }
    foreach (['backup_location' => 'AttributeString', 'backup_retention_days' => 'AttributeInteger', 'snapshot_hours_utc' => 'AttributeString'] as $field => $type) {
        $definition = $service->xpath("fields/field[@id='$field' and is_null_allowed='true' and not(default_value)]")[0] ?? null;
        if (
            $definition === null || (string) $definition->attributes('xsi', true)->type !== $type
            || !$service->xpath("presentation/details//item[@id='fieldset:Cloud:Backup']/items/item[@id='$field']")
            || !$service->xpath("presentation/search/items/item[@id='$field']")
        ) {
            throw new RuntimeException("Unexpected managed database backup field: $field.");
        }
    }
    $networkGroup = "presentation/details/items/item[@id='col:col2']/items/item[@id='fieldset:Cloud:Network']/items";
    foreach (['cloud_lan_id', 'address', 'dns_name'] as $field) {
        if (
            !$service->xpath("$networkGroup/item[@id='$field']")
            || !$service->xpath("fields/field[@id='$field' and is_null_allowed='true']")
        ) {
            throw new RuntimeException("Expected optional $field in the database service's Network fieldset.");
        }
    }
    $serviceBridge = $model->xpath("classes/class[@id='CloudDatabaseService']")[0];
    if (
        !$serviceBridge->xpath("fields/field[@id='ipaddress_id' and target_class='IPAddress' and is_null_allowed='true']")
        || !$serviceBridge->xpath("fields/field[@id='address' and @_delta='delete']")
        || !$serviceBridge->xpath("$networkGroup/item[@id='address' and @_delta='delete']")
        || !$serviceBridge->xpath("$networkGroup/item[@id='ipaddress_id' and @_delta='define']")
        || !$service->xpath("fields/field[@id='cloud_lan_id' and target_class='CloudLan']")
        || !$cloudLan->xpath("fields/field[@id='database_services_list' and linked_class='CloudDatabaseService' and ext_key_to_me='cloud_lan_id']")
        || !$cloudLan->xpath("relations/relation[@id='impacts']//neighbour[attribute='database_services_list']")
    ) {
        throw new RuntimeException('Unexpected managed database service LAN or TeemIP mapping.');
    }
}
