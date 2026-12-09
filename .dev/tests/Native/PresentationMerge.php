<?php

/**
 * Exercise the NIC form and VPN summary with iTop's XML merger and installed module sources.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use MFDocument;
use ModelFactory;
use RuntimeException;

/**
 * Merge the presentation deltas from one module for the classes under test.
 *
 * @param ModelFactory $factory Native iTop merger.
 * @param string $module Directory containing the module's datamodel XML.
 * @param array<string,MFDocument> $forms Presentation documents indexed by class.
 * @param array<string,string> $parents Persistent parents used for inherited summaries.
 * @throws RuntimeException When a module's XML cannot be loaded.
 */
function mergePresentationModule(ModelFactory $factory, string $module, array $forms, array &$parents): void
{
    $xml = new MFDocument();
    $file = $module . '/datamodel.' . basename($module) . '.xml';
    if (!$xml->load($file, LIBXML_NONET)) {
        throw new RuntimeException("Cannot read model XML: $file");
    }
    foreach ($xml->GetNodes('/itop_design/classes/class') as $class) {
        $name = $class->getAttribute('id');
        if (!isset($forms[$name])) {
            continue;
        }
        foreach ($class->GetNodes('parent') as $parent) {
            $parents[$name] = $parent->textContent;
        }
        foreach ($class->GetNodes('presentation') as $presentation) {
            $factory->LoadDelta($presentation, $forms[$name]->documentElement);
        }
    }
}

/**
 * Check the final LAN placement and effective endpoint summary for one module order.
 *
 * @param string $profile Name printed in diagnostics.
 * @param list<string> $modules Module source directories in load order.
 * @param bool $withBridge Whether the cloud bridge and TeemIP adaptor are installed.
 * @throws RuntimeException When the merged form or summary differs from the profile.
 */
function verifyMergedPresentations(string $profile, array $modules, bool $withBridge): void
{
    $forms = [];
    $parents = [];
    $factory = new ModelFactory([]);
    $gateways = ['CloudVpnGateway', 'CloudIpsecGateway', 'CloudWireGuardGateway'];
    foreach (['LogicalInterface', ...$gateways] as $class) {
        $forms[$class] = new MFDocument();
        $forms[$class]->loadXML('<class/>');
    }
    foreach ($modules as $module) {
        mergePresentationModule($factory, $module, $forms, $parents);
    }
    foreach ($forms as $form) {
        $form->documentElement->ApplyChanges();
    }

    $details = '/class/presentation/details';
    $lan = "item[@id='cloud_lan_id']";
    $group = $withBridge ? 'Class:IPInterface:l2info' : 'ConfigMgmt:otherinfo';
    $column = "$details/items/item[@id='col:col2']/items";
    $nic = $forms['LogicalInterface'];
    if ($nic->GetNodes("$details//$lan")->length !== 1
        || $nic->GetNodes("$column/item[@id='fieldset:$group']/items/$lan")->length !== 1) {
        throw new RuntimeException("$profile: expected exactly one Cloud LAN in the NIC's right-hand $group fieldset.");
    }

    $endpoint = $withBridge ? 'public_endpoint_id' : 'public_endpoint';
    foreach ($gateways as $class) {
        $owner = $class;
        while (isset($forms[$owner]) && !$forms[$owner]->GetNodes('/class/presentation/summary')->length) {
            $owner = $parents[$owner] ?? '';
        }
        if (!isset($parents[$class], $forms[$owner])) {
            throw new RuntimeException("$profile: missing effective summary for $class.");
        }
        $items = $forms[$owner]->GetNodes('/class/presentation/summary/items/item');
        $endpoints = [];
        foreach ($items as $item) {
            $id = $item->getAttribute('id');
            if (in_array($id, ['public_endpoint', 'public_endpoint_id'], true)) {
                $endpoints[] = $id;
            }
        }
        if ($endpoints !== [$endpoint]) {
            throw new RuntimeException("$profile: expected exactly one $endpoint in the $class summary.");
        }
    }
    echo "$profile: NIC form and VPN summaries passed.\n";
}

if (!isset($argv[2], $argv[3])) {
    throw new RuntimeException('Usage: php .dev/tests/run.php Presentation <itop-web-root> <teemip-bundle-root>');
}
$web = realpath($argv[2]);
$teemip = realpath($argv[3]);
if ($web === false || !is_file($web . '/approot.inc.php') || $teemip === false) {
    throw new RuntimeException('Supply the iTop web root and the unpacked TeemIP bundle root.');
}
require_once $web . '/approot.inc.php';
require_once APPROOT . 'setup/modelfactory.class.inc.php';

$root = dirname(__DIR__, 3);
$native = $web . '/datamodels/2.x/itop-virtualization-mgmt';
$cloud = $root . '/br-cloud-datamodel';
$adaptor = $teemip . '/teemip-virtualization-mgmt-adaptor';
$bridge = $root . '/br-cloud-datamodel-bridge-for-teemip';

verifyMergedPresentations('Bare', [$native, $cloud], false);
verifyMergedPresentations('Cloud before TeemIP', [$native, $cloud, $adaptor, $bridge], true);
verifyMergedPresentations('TeemIP before Cloud', [$native, $adaptor, $cloud, $bridge], true);
