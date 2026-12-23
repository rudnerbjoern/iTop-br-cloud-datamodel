<?php

/**
 * Verify cloud CI navigation, lifecycle, scoped identities and standard presentations.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use PHPUnit\Framework\Assert;
use SimpleXMLElement;

/**
 * Verify cloud CI navigation, lifecycle, scoped identities and standard presentations.
 *
 * @throws \PHPUnit\Framework\Exception If the test cannot verify the expected result.
 */
function VerifyCloudInventoryXml(SimpleXMLElement $base): void
{
    $menu = Nodes($base, "menus/menu[@id='CloudInfrastructure' and parent='ConfigManagement']")[0] ?? null;
    if ($menu === null || (float) $menu->rank !== 1.1) {
        Assert::fail('Cloud infrastructure must follow the native Configuration Management overview.');
    }
    $sections = [
        [10 => 'Cloud'],
        [10 => 'CloudLan', 20 => 'CloudPrivateCrossConnect', 30 => 'CloudNatGateway'],
        [10 => 'CloudIpsecGateway', 20 => 'CloudWireGuardGateway', 30 => 'CloudSecurityGroup'],
        [10 => 'CloudClassicLoadBalancer', 20 => 'CloudNetworkLoadBalancer', 30 => 'CloudApplicationLoadBalancer',
            40 => 'CloudLoadBalancerTargetGroup'],
        [10 => 'CloudBlockVolume', 30 => 'CloudBackupUnit', 40 => 'CloudObjectStorageBucket'],
        [10 => 'CloudDatabaseService'],
        [10 => 'CloudCertificate', 20 => 'CloudCertificateAutomation', 30 => 'CloudCertificateProvider'],
    ];
    foreach ($sections as $cell => $classes) {
        foreach ($classes as $rank => $class) {
            AssertDashboardBadge($base, $class, $cell, $rank);
        }
    }
    foreach (['CloudCertificateProvider', 'CloudCertificateAutomation', 'CloudCertificate'] as $name) {
        $certificateClass = Nodes($base, "classes/class[@id='$name' and parent='FunctionalCI']")[0];
        AssertIdentity($certificateClass, ['org_id', 'provider_id', 'provider_resource_id']);
    }
    $gpu = Nodes($base, "classes/class[@id='CloudGpu' and parent='FunctionalCI']")[0];
    AssertIdentity($gpu, ['virtualmachine_id', 'provider_resource_id']);
    $vm = Nodes($base, "classes/class[@id='VirtualMachine']")[0];
    if (
        !Nodes($vm, "fields/field[@id='cloud_gpus_list' and linked_class='CloudGpu' and ext_key_to_me='virtualmachine_id']")
        || !Nodes($vm, "presentation/details/items/item[@id='cloud_gpus_list']")
        || !Nodes($vm, "relations/relation[@id='impacts']/neighbours/neighbour[attribute='cloud_gpus_list']")
    ) {
        Assert::fail('Each VM must expose its GPU cards through its form and impact graph.');
    }
    $network = Nodes($base, "classes/class[@id='CloudNetworkResource' and parent='FunctionalCI' and properties/abstract='true']")[0] ?? null;
    if ($network === null || Nodes($network, 'properties/uniqueness_rules/rule')) {
        Assert::fail('Each network resource type must define its own identity.');
    }
    $form = $network->presentation;
    foreach (['details', 'search', 'default_search', 'list'] as $view) {
        if (!Nodes($form, "$view/items/item")) {
            Assert::fail("Missing shared Cloud network resource view: $view.");
        }
    }
    foreach (
        ['col:col1' => ['ConfigMgmt:baseinfo', 'Virtualization:moreinfo'],
        'col:col2' => ['ConfigMgmt:dates', 'ConfigMgmt:otherinfo']] as $column => $groups
    ) {
        foreach ($groups as $group) {
            if (!Nodes($form, "details/items/item[@id='$column']/items/item[@id='fieldset:$group']/items/item")) {
                Assert::fail("Missing or empty $group fieldset on CloudNetworkResource.");
            }
        }
    }
    foreach (['contacts_list', 'documents_list', 'applicationsolution_list'] as $tab) {
        if (!Nodes($form, "details/items/item[@id='$tab']")) {
            Assert::fail("Missing CloudNetworkResource relationship tab: $tab.");
        }
    }
    $cloudLan = Nodes($base, "classes/class[@id='CloudLan']")[0];
    $volume = Nodes($base, "classes/class[@id='CloudBlockVolume' and parent='FunctionalCI']")[0];
    $service = Nodes($base, "classes/class[@id='CloudDatabaseService' and parent='FunctionalCI']")[0];
    $crossConnect = Nodes($base, "classes/class[@id='CloudPrivateCrossConnect' and parent='FunctionalCI']")[0];
    if (
        !Nodes($crossConnect, "fields/field[@id='lans_list' and linked_class='CloudLan' and ext_key_to_me='cross_connect_id']")
        || !Nodes($cloudLan, "fields/field[@id='cross_connect_id' and target_class='CloudPrivateCrossConnect' and is_null_allowed='true']")
        || !Nodes($cloudLan, "presentation/list//item[@id='cloud_id']")
        || !Nodes($crossConnect, "presentation/details//item[@id='lans_list']")
    ) {
        Assert::fail('Each private cross connect must list its LANs with their respective Clouds.');
    }
    $backupUnit = Nodes($base, "classes/class[@id='CloudBackupUnit' and parent='FunctionalCI']")[0];
    $email = Nodes($backupUnit, "fields/field[@id='email' and is_null_allowed='true']")[0] ?? null;
    if (
        $email === null || (string) $email->attributes('xsi', true)->type !== 'AttributeEmailAddress'
        || !Nodes($backupUnit, "fields/field[@id='volumes_list' and linked_class='CloudBlockVolume' and ext_key_to_me='backup_unit_id']")
        || !Nodes($volume, "fields/field[@id='backup_unit_id' and target_class='CloudBackupUnit' and is_null_allowed='true']")
        || !Nodes($backupUnit, "presentation/details//item[@id='volumes_list']")
        || !Nodes($volume, "presentation/details//item[@id='backup_unit_id']")
    ) {
        Assert::fail('Each backup unit must expose its optional registered email and volumes assigned at provisioning.');
    }
    $bucket = Nodes($base, "classes/class[@id='CloudObjectStorageBucket' and parent='FunctionalCI']")[0];
    AssertIdentity($bucket, ['provider_id', 'owner_type', 'owner_identifier', 'name']);
    if (
        array_map('strval', Nodes($bucket, "fields/field[@id='owner_type']/values/value/code")) !== ['contract', 'user']
        || !Nodes($bucket, "fields/field[@id='owner_identifier' and is_null_allowed='false']")
        || !Nodes($bucket, "fields/field[@id='region' and is_null_allowed='true']")
    ) {
        Assert::fail('Each bucket requires an owner scope and accepts an unknown region.');
    }
    foreach ([$network, $volume, $service, $crossConnect, $backupUnit, $bucket] as $managedCi) {
        $status = Nodes($managedCi, "fields/field[@id='status']")[0] ?? null;
        if (
            $status === null || (string) $status->attributes('xsi', true)->type !== 'AttributeEnum'
            || (string) $status->default_value !== 'implementation' || (string) $status->is_null_allowed !== 'false'
            || array_map('strval', Nodes($status, 'values/value/code')) !== ['implementation', 'production', 'obsolete']
            || (string) $managedCi->properties->obsolescence->condition !== "status = 'obsolete'"
        ) {
            Assert::fail("Unexpected native lifecycle for {$managedCi['id']}.");
        }
        $views = (string) $managedCi['id'] === 'CloudNetworkResource' ? ['details', 'search', 'default_search'] : ['details', 'search', 'default_search', 'list'];
        foreach ($views as $view) {
            if (!Nodes($managedCi, "presentation/$view//item[@id='status']")) {
                Assert::fail("Missing {$managedCi['id']} status in $view.");
            }
        }
    }
    foreach (
        ['CloudBackupUnit' => ['provider_resource_id'], 'CloudPrivateCrossConnect' => ['provider_resource_id'], 'CloudBlockVolume' => ['cloud_id', 'provider_resource_id'],
        'lnkCloudBlockVolumeToVirtualMachine' => ['volume_id', 'virtualmachine_id']] as $class => $keys
    ) {
        AssertIdentity(Nodes($base, "classes/class[@id='$class']")[0], $keys);
    }
    $gateway = Nodes($base, "classes/class[@id='CloudNatGateway' and parent='CloudNetworkResource']")[0] ?? null;
    $cloud = Nodes($base, "classes/class[@id='Cloud']")[0];
    $resources = Nodes($cloud, "fields/field[@id='cloud_network_resources_list']")[0] ?? null;
    if (
        $gateway === null || $resources === null
        || (string) $resources->attributes('xsi', true)->type !== 'AttributeLinkedSet'
        || (string) $resources->linked_class !== 'CloudNetworkResource' || (string) $resources->ext_key_to_me !== 'cloud_id'
        || (string) $resources->edit_mode !== 'none'
        || !Nodes($cloud, "presentation/details/items/item[@id='cloud_network_resources_list']")
        || array_map('strval', Nodes($network, 'presentation/list/items/item/@id')) !== ['finalclass']
    ) {
        Assert::fail('The read-only Cloud resource tab must show the linked name and concrete resource class.');
    }
    $parent = Nodes($network, "fields/field[@id='cloud_id' and target_class='Cloud' and is_null_allowed='false']")[0] ?? null;
    $id = Nodes($network, "fields/field[@id='provider_resource_id' and is_null_allowed='false']")[0] ?? null;
    if (
        $parent === null || (string) $parent->attributes('xsi', true)->type !== 'AttributeExternalKey'
        || $id === null || (string) $id->attributes('xsi', true)->type !== 'AttributeString'
        || !Nodes($network, "fields/field[@id='cloud_name' and extkey_attcode='cloud_id' and target_attcode='name']")
    ) {
        Assert::fail('Network resources require a Cloud reference, its displayed name and a provider resource ID.');
    }
}

/**
 * Check the effective views of each project-defined class, including inherited views.
 *
 * @param SimpleXMLElement ...$modules Neutral model modules in dependency order.
 * @throws \PHPUnit\Framework\Exception If the test cannot verify the expected result.
 */
function VerifyPresentationViews(SimpleXMLElement ...$modules): void
{
    $classes = [];
    foreach ($modules as $module) {
        foreach (Nodes($module, 'classes/class[parent]') as $class) {
            $classes[(string) $class['id']] = $class;
        }
    }
    foreach ($classes as $name => $class) {
        foreach (['details', 'list', 'search', 'default_search', 'summary'] as $view) {
            $source = $class;
            while ($source !== null && !isset($source->presentation->$view)) {
                $source = $classes[(string) $source->parent] ?? null;
            }
            $fields = $source === null ? [] : array_map('strval', Nodes($source, "presentation/$view/items/item/@id"));
            if (!$fields || ($view === 'summary' && count($fields) !== count(array_unique($fields)))) {
                Assert::fail("Invalid effective $view presentation on $name.");
            }
        }
    }
}
