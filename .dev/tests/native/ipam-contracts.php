<?php

/**
 * Verify link identity and selectors for Cloud allocations to TeemIP blocks and subnets.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use PHPUnit\Framework\Assert;
use SimpleXMLElement;

/**
 * Verify link identity and selectors for Cloud allocations to TeemIP blocks and subnets.
 *
 * @throws \PHPUnit\Framework\Exception If the test cannot verify the expected result.
 */
function VerifyIpamXml(SimpleXMLElement $model): void
{
    $list = Nodes($model, "classes/class[@id='Cloud']/fields/field[@id='ip_objects_list']")[0] ?? null;
    $link = Nodes($model, "classes/class[@id='lnkCloudToIPObject']")[0] ?? null;
    if (
        $list === null || $link === null || (string) $list->attributes('xsi', true)->type !== 'AttributeLinkedSetIndirect'
        || (string) $list->linked_class !== 'lnkCloudToIPObject' || (string) $list->ext_key_to_me !== 'cloud_id'
        || (string) $list->ext_key_to_remote !== 'ipobject_id'
    ) {
        Assert::fail('Unexpected Cloud IP object list.');
    }
    foreach (['cloud_id' => 'Cloud', 'ipobject_id' => 'IPObject'] as $code => $target) {
        $key = Nodes($link, "fields/field[@id='$code']")[0] ?? null;
        if (
            $key === null || (string) $key->attributes('xsi', true)->type !== 'AttributeExternalKey'
            || (string) $key->target_class !== $target || (string) $key->is_null_allowed !== 'false'
        ) {
            Assert::fail("Unexpected Cloud IP object link endpoint: $code");
        }
    }
    $filter = 'SELECT IPObject WHERE id IN (SELECT IPBlock) OR id IN (SELECT IPSubnet)';
    $remote = Nodes($link, "fields/field[@id='ipobject_id']")[0];
    foreach ([$list, $remote] as $selector) {
        if (preg_replace('/\s+/', ' ', trim((string) $selector->filter)) !== $filter) {
            Assert::fail('Both IP object selectors must restrict choices to blocks and subnets.');
        }
    }
    $rules = Nodes($link, "properties/uniqueness_rules/rule[is_blocking='true']/attributes");
    $pairRule = false;
    foreach ($rules as $attributes) {
        $codes = array_map('strval', Nodes($attributes, 'attribute/@id'));
        sort($codes);
        if ($codes === ['cloud_id', 'ipobject_id']) {
            $pairRule = true;
        }
    }
    if (!$pairRule) {
        Assert::fail('The Cloud and IP object must form a unique pair.');
    }
}
