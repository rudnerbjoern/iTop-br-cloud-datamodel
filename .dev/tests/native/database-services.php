<?php

/**
 * Verify database service fields, LAN membership and the address representation for each profile.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use PHPUnit\Framework\Assert;
use SimpleXMLElement;

/**
 * Verify database service fields, LAN membership and the address representation for each profile.
 *
 * @throws \PHPUnit\Framework\Exception If the test cannot verify the expected result.
 */
function VerifyDatabaseXml(SimpleXMLElement $base, SimpleXMLElement $model): void
{
    $cloudLan = Nodes($base, "classes/class[@id='CloudLan']")[0];
    $service = Nodes($base, "classes/class[@id='CloudDatabaseService' and parent='FunctionalCI']")[0];
    $dns = Nodes($service, "fields/field[@id='dns_name']")[0] ?? null;
    if (
        $dns === null || (string) $dns->attributes('xsi', true)->type !== 'AttributeString'
        || (string) $dns->is_null_allowed !== 'true'
        || !Nodes($service, "presentation/details//item[@id='col:col2']//item[@id='dns_name']")
        || !Nodes($service, "presentation/search//item[@id='dns_name']")
        || !Nodes($service, "presentation/summary//item[@id='dns_name']")
    ) {
        Assert::fail('The managed database service must expose its optional DNS name.');
    }
    foreach (['backup_location' => 'AttributeString', 'backup_retention_days' => 'AttributeInteger', 'snapshot_hours_utc' => 'AttributeString'] as $field => $type) {
        $definition = Nodes($service, "fields/field[@id='$field' and is_null_allowed='true' and not(default_value)]")[0] ?? null;
        if (
            $definition === null || (string) $definition->attributes('xsi', true)->type !== $type
            || !Nodes($service, "presentation/details//item[@id='fieldset:Cloud:Backup']/items/item[@id='$field']")
            || !Nodes($service, "presentation/search/items/item[@id='$field']")
        ) {
            Assert::fail("Unexpected managed database backup field: $field.");
        }
    }
    $networkGroup = "presentation/details/items/item[@id='col:col2']/items/item[@id='fieldset:Cloud:Network']/items";
    foreach (['cloud_lan_id', 'address', 'dns_name'] as $field) {
        if (
            !Nodes($service, "$networkGroup/item[@id='$field']")
            || !Nodes($service, "fields/field[@id='$field' and is_null_allowed='true']")
        ) {
            Assert::fail("Expected optional $field in the database service's Network fieldset.");
        }
    }
    $serviceBridge = Nodes($model, "classes/class[@id='CloudDatabaseService']")[0];
    if (
        !Nodes($serviceBridge, "fields/field[@id='ipaddress_id' and target_class='IPAddress' and is_null_allowed='true']")
        || !Nodes($serviceBridge, "fields/field[@id='address' and @_delta='delete']")
        || !Nodes($serviceBridge, "$networkGroup/item[@id='address' and @_delta='delete']")
        || !Nodes($serviceBridge, "$networkGroup/item[@id='ipaddress_id' and @_delta='define']")
        || !Nodes($service, "fields/field[@id='cloud_lan_id' and target_class='CloudLan']")
        || !Nodes($cloudLan, "fields/field[@id='database_services_list' and linked_class='CloudDatabaseService' and ext_key_to_me='cloud_lan_id']")
        || !Nodes($cloudLan, "relations/relation[@id='impacts']//neighbour[attribute='database_services_list']")
    ) {
        Assert::fail('Unexpected managed database service LAN or TeemIP mapping.');
    }
}
