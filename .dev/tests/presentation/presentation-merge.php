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
 * @param string $sModule Directory containing the module's datamodel XML.
 * @param array<string,MFDocument> $aForms Presentation documents indexed by class.
 * @param array<string,string> $aParents Persistent parents used for inherited summaries.
 * @throws RuntimeException When a module's XML cannot be loaded.
 */
function MergePresentationModule(ModelFactory $factory, string $sModule, array $aForms, array &$aParents): void
{
    $xml = new MFDocument();
    $file = $sModule.'/datamodel.'.basename($sModule).'.xml';
    if (!$xml->load($file, LIBXML_NONET)) {
        throw new RuntimeException("Cannot read model XML: $file");
    }
    foreach ($xml->GetNodes('/itop_design/classes/class') as $class) {
        $name = $class->getAttribute('id');
        if (!isset($aForms[$name])) {
            continue;
        }
        foreach ($class->GetNodes('parent') as $parent) {
            $aParents[$name] = $parent->textContent;
        }
        foreach ($class->GetNodes('presentation') as $presentation) {
            $factory->LoadDelta($presentation, $aForms[$name]->documentElement);
        }
    }
}

/**
 * Check the final LAN placement and effective endpoint summary for one module order.
 *
 * @param string $sProfile Name printed in diagnostics.
 * @param list<string> $aModules Module source directories in load order.
 * @param bool $bWithBridge Whether the cloud bridge and TeemIP adaptor are installed.
 * @throws RuntimeException When the merged form or summary differs from the profile.
 */
function VerifyMergedPresentations(string $sProfile, array $aModules, bool $bWithBridge): void
{
    $forms = [];
    $parents = [];
    $factory = new ModelFactory([]);
    $gateways = ['CloudVpnGateway', 'CloudIpsecGateway', 'CloudWireGuardGateway'];
    foreach (['LogicalInterface', ...$gateways] as $class) {
        $forms[$class] = new MFDocument();
        $forms[$class]->loadXML('<class/>');
    }
    foreach ($aModules as $module) {
        MergePresentationModule($factory, $module, $forms, $parents);
    }
    foreach ($forms as $form) {
        $form->documentElement->ApplyChanges();
    }

    $details = '/class/presentation/details';
    $lan = "item[@id='cloud_lan_id']";
    $group = $bWithBridge ? 'Class:IPInterface:l2info' : 'ConfigMgmt:otherinfo';
    $column = "$details/items/item[@id='col:col2']/items";
    $nic = $forms['LogicalInterface'];
    if (
        $nic->GetNodes("$details//$lan")->length !== 1
        || $nic->GetNodes("$column/item[@id='fieldset:$group']/items/$lan")->length !== 1
    ) {
        throw new RuntimeException("$sProfile: expected exactly one Cloud LAN in the NIC's right-hand $group fieldset.");
    }

    $endpoint = $bWithBridge ? 'public_endpoint_id' : 'public_endpoint';
    foreach ($gateways as $class) {
        $owner = $class;
        while (isset($forms[$owner]) && !$forms[$owner]->GetNodes('/class/presentation/summary')->length) {
            $owner = $parents[$owner] ?? '';
        }
        if (!isset($parents[$class], $forms[$owner])) {
            throw new RuntimeException("$sProfile: missing effective summary for $class.");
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
            throw new RuntimeException("$sProfile: expected exactly one $endpoint in the $class summary.");
        }
    }
    echo "$sProfile: NIC form and VPN summaries passed.\n";
}

if (!isset($argv[1], $argv[2])) {
    throw new RuntimeException('Usage: php .dev/tests/presentation/presentation-merge.php <itop-web-root> <teemip-bundle-root>');
}
$web = realpath($argv[1]);
$teemip = realpath($argv[2]);
if ($web === false || !is_file($web.'/approot.inc.php') || $teemip === false) {
    throw new RuntimeException('Supply the iTop web root and the unpacked TeemIP bundle root.');
}
require_once $web.'/approot.inc.php';
require_once $web.'/setup/modelfactory.class.inc.php';

$root = dirname(__DIR__, 3);
$native = $web.'/datamodels/2.x/itop-virtualization-mgmt';
$cloud = $root.'/br-cloud-datamodel';
$adaptor = $teemip.'/teemip-virtualization-mgmt-adaptor';
$bridge = $root.'/br-cloud-datamodel-bridge-for-teemip';

VerifyMergedPresentations('Bare', [$native, $cloud], false);
VerifyMergedPresentations('Cloud before TeemIP', [$native, $cloud, $adaptor, $bridge], true);
VerifyMergedPresentations('TeemIP before Cloud', [$native, $adaptor, $cloud, $bridge], true);
