<?php

/**
 * Verify cloud CI navigation, lifecycle, scoped identities and standard presentations.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use RuntimeException;
use SimpleXMLElement;

/** Verify cloud CI navigation, lifecycle, scoped identities and standard presentations. */
function VerifyCloudInventoryXml(SimpleXMLElement $base): void
{
    $menu = $base->xpath("menus/menu[@id='CloudInfrastructure' and parent='ConfigManagement']")[0] ?? null;
    if ($menu === null || (float) $menu->rank !== 1.1) {
        throw new RuntimeException('Cloud infrastructure must follow the native Configuration Management overview.');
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
        $certificateClass = $base->xpath("classes/class[@id='$name' and parent='FunctionalCI']")[0];
        AssertIdentity($certificateClass, ['org_id', 'provider_id', 'provider_resource_id']);
    }
    $gpu = $base->xpath("classes/class[@id='CloudGpu' and parent='FunctionalCI']")[0];
    AssertIdentity($gpu, ['virtualmachine_id', 'provider_resource_id']);
    $vm = $base->xpath("classes/class[@id='VirtualMachine']")[0];
    if (
        !$vm->xpath("fields/field[@id='cloud_gpus_list' and linked_class='CloudGpu' and ext_key_to_me='virtualmachine_id']")
        || !$vm->xpath("presentation/details/items/item[@id='cloud_gpus_list']")
        || !$vm->xpath("relations/relation[@id='impacts']/neighbours/neighbour[attribute='cloud_gpus_list']")
    ) {
        throw new RuntimeException('Each VM must expose its GPU cards through its form and impact graph.');
    }
    $network = $base->xpath("classes/class[@id='CloudNetworkResource' and parent='FunctionalCI' and properties/abstract='true']")[0] ?? null;
    if ($network === null || $network->xpath('properties/uniqueness_rules/rule')) {
        throw new RuntimeException('Each network resource type must define its own identity.');
    }
    $form = $network->presentation;
    foreach (['details', 'search', 'default_search', 'list'] as $view) {
        if (!$form->xpath("$view/items/item")) {
            throw new RuntimeException("Missing shared Cloud network resource view: $view.");
        }
    }
    foreach (
        ['col:col1' => ['ConfigMgmt:baseinfo', 'Virtualization:moreinfo'],
        'col:col2' => ['ConfigMgmt:dates', 'ConfigMgmt:otherinfo']] as $column => $groups
    ) {
        foreach ($groups as $group) {
            if (!$form->xpath("details/items/item[@id='$column']/items/item[@id='fieldset:$group']/items/item")) {
                throw new RuntimeException("Missing or empty $group fieldset on CloudNetworkResource.");
            }
        }
    }
    foreach (['contacts_list', 'documents_list', 'applicationsolution_list'] as $tab) {
        if (!$form->xpath("details/items/item[@id='$tab']")) {
            throw new RuntimeException("Missing CloudNetworkResource relationship tab: $tab.");
        }
    }
    $cloudLan = $base->xpath("classes/class[@id='CloudLan']")[0];
    $volume = $base->xpath("classes/class[@id='CloudBlockVolume' and parent='FunctionalCI']")[0];
    $service = $base->xpath("classes/class[@id='CloudDatabaseService' and parent='FunctionalCI']")[0];
    $crossConnect = $base->xpath("classes/class[@id='CloudPrivateCrossConnect' and parent='FunctionalCI']")[0];
    if (
        !$crossConnect->xpath("fields/field[@id='lans_list' and linked_class='CloudLan' and ext_key_to_me='cross_connect_id']")
        || !$cloudLan->xpath("fields/field[@id='cross_connect_id' and target_class='CloudPrivateCrossConnect' and is_null_allowed='true']")
        || !$cloudLan->xpath("presentation/list//item[@id='cloud_id']")
        || !$crossConnect->xpath("presentation/details//item[@id='lans_list']")
    ) {
        throw new RuntimeException('Each private cross connect must list its LANs with their respective Clouds.');
    }
    $backupUnit = $base->xpath("classes/class[@id='CloudBackupUnit' and parent='FunctionalCI']")[0];
    $email = $backupUnit->xpath("fields/field[@id='email' and is_null_allowed='true']")[0] ?? null;
    if (
        $email === null || (string) $email->attributes('xsi', true)->type !== 'AttributeEmailAddress'
        || !$backupUnit->xpath("fields/field[@id='volumes_list' and linked_class='CloudBlockVolume' and ext_key_to_me='backup_unit_id']")
        || !$volume->xpath("fields/field[@id='backup_unit_id' and target_class='CloudBackupUnit' and is_null_allowed='true']")
        || !$backupUnit->xpath("presentation/details//item[@id='volumes_list']")
        || !$volume->xpath("presentation/details//item[@id='backup_unit_id']")
    ) {
        throw new RuntimeException('Each backup unit must expose its optional registered email and volumes assigned at provisioning.');
    }
    $bucket = $base->xpath("classes/class[@id='CloudObjectStorageBucket' and parent='FunctionalCI']")[0];
    AssertIdentity($bucket, ['provider_id', 'owner_type', 'owner_identifier', 'name']);
    if (
        array_map('strval', $bucket->xpath("fields/field[@id='owner_type']/values/value/code")) !== ['contract', 'user']
        || !$bucket->xpath("fields/field[@id='owner_identifier' and is_null_allowed='false']")
        || !$bucket->xpath("fields/field[@id='region' and is_null_allowed='true']")
    ) {
        throw new RuntimeException('Each bucket requires an owner scope and accepts an unknown region.');
    }
    foreach ([$network, $volume, $service, $crossConnect, $backupUnit, $bucket] as $managedCi) {
        $status = $managedCi->xpath("fields/field[@id='status']")[0] ?? null;
        if (
            $status === null || (string) $status->attributes('xsi', true)->type !== 'AttributeEnum'
            || (string) $status->default_value !== 'implementation' || (string) $status->is_null_allowed !== 'false'
            || array_map('strval', $status->xpath('values/value/code')) !== ['implementation', 'production', 'obsolete']
            || (string) $managedCi->properties->obsolescence->condition !== "status = 'obsolete'"
        ) {
            throw new RuntimeException("Unexpected native lifecycle for {$managedCi['id']}.");
        }
        $views = (string) $managedCi['id'] === 'CloudNetworkResource' ? ['details', 'search', 'default_search'] : ['details', 'search', 'default_search', 'list'];
        foreach ($views as $view) {
            if (!$managedCi->xpath("presentation/$view//item[@id='status']")) {
                throw new RuntimeException("Missing {$managedCi['id']} status in $view.");
            }
        }
    }
    foreach (
        ['CloudBackupUnit' => ['provider_resource_id'], 'CloudPrivateCrossConnect' => ['provider_resource_id'], 'CloudBlockVolume' => ['cloud_id', 'provider_resource_id'],
        'lnkCloudBlockVolumeToVirtualMachine' => ['volume_id', 'virtualmachine_id']] as $class => $keys
    ) {
        AssertIdentity($base->xpath("classes/class[@id='$class']")[0], $keys);
    }
    $gateway = $base->xpath("classes/class[@id='CloudNatGateway' and parent='CloudNetworkResource']")[0] ?? null;
    $cloud = $base->xpath("classes/class[@id='Cloud']")[0];
    $resources = $cloud->xpath("fields/field[@id='cloud_network_resources_list']")[0] ?? null;
    if (
        $gateway === null || $resources === null
        || (string) $resources->attributes('xsi', true)->type !== 'AttributeLinkedSet'
        || (string) $resources->linked_class !== 'CloudNetworkResource' || (string) $resources->ext_key_to_me !== 'cloud_id'
        || (string) $resources->edit_mode !== 'none'
        || !$cloud->xpath("presentation/details/items/item[@id='cloud_network_resources_list']")
        || array_map('strval', $network->xpath('presentation/list/items/item/@id')) !== ['finalclass']
    ) {
        throw new RuntimeException('The read-only Cloud resource tab must show the linked name and concrete resource class.');
    }
    $parent = $network->xpath("fields/field[@id='cloud_id' and target_class='Cloud' and is_null_allowed='false']")[0] ?? null;
    $id = $network->xpath("fields/field[@id='provider_resource_id' and is_null_allowed='false']")[0] ?? null;
    if (
        $parent === null || (string) $parent->attributes('xsi', true)->type !== 'AttributeExternalKey'
        || $id === null || (string) $id->attributes('xsi', true)->type !== 'AttributeString'
        || !$network->xpath("fields/field[@id='cloud_name' and extkey_attcode='cloud_id' and target_attcode='name']")
    ) {
        throw new RuntimeException('Network resources require a Cloud reference, its displayed name and a provider resource ID.');
    }
}

/**
 * Check the effective views of each project-defined class, including inherited views.
 *
 * @param SimpleXMLElement ...$modules Neutral model modules in dependency order.
 * @throws RuntimeException When a class lacks a view or its summary repeats a field.
 */
function VerifyPresentationViews(SimpleXMLElement ...$modules): void
{
    $classes = [];
    foreach ($modules as $module) {
        foreach ($module->xpath('classes/class[parent]') as $class) {
            $classes[(string) $class['id']] = $class;
        }
    }
    foreach ($classes as $name => $class) {
        foreach (['details', 'list', 'search', 'default_search', 'summary'] as $view) {
            $source = $class;
            while ($source !== null && !isset($source->presentation->$view)) {
                $source = $classes[(string) $source->parent] ?? null;
            }
            $fields = $source === null ? [] : array_map('strval', $source->xpath("presentation/$view/items/item/@id"));
            if (!$fields || ($view === 'summary' && count($fields) !== count(array_unique($fields)))) {
                throw new RuntimeException("Invalid effective $view presentation on $name.");
            }
        }
    }
}
