<?php

/**
 * Assert identities and navigation entries declared in the XML model.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use PHPUnit\Framework\Assert;
use SimpleXMLElement;

/**
 * @return list<SimpleXMLElement> Matching elements in document order.
 * @throws \PHPUnit\Framework\Exception If the test cannot verify the expected result.
 */
function Nodes(SimpleXMLElement $oNode, string $sPath): array
{
    $nodes = $oNode->xpath($sPath);
    Assert::assertIsArray($nodes, $sPath);

    return array_values($nodes);
}

/**
 * Check reconciliation and blocking uniqueness against the same ordered attribute codes.
 *
 * @param list<string> $aKeys
 * @throws \PHPUnit\Framework\Exception If the test cannot verify the expected result.
 */
function AssertIdentity(?SimpleXMLElement $node, array $aKeys): void
{
    Assert::assertNotNull($node);
    foreach (['reconciliation', "uniqueness_rules/rule[is_blocking='true']"] as $path) {
        $codes = array_map('strval', Nodes($node, "properties/$path/attributes/attribute/@id"));
        if ($codes !== $aKeys) {
            Assert::fail("Unexpected $path for {$node['id']}.");
        }
    }
}

/**
 * Check a class badge at its expected rank in the Cloud infrastructure dashboard.
 *
 * @param SimpleXMLElement $model Module XML declaring the badge.
 * @param string $sClass Class opened by the badge.
 * @param int $iCell Dashboard cell containing the badge.
 * @param int $iRank Display order within that cell, including optional module contributions.
 * @throws \PHPUnit\Framework\Exception If the test cannot verify the expected result.
 */
function AssertDashboardBadge(SimpleXMLElement $model, string $sClass, int $iCell, int $iRank): void
{
    $cells = "menus/menu[@id='CloudInfrastructure']/definition/cells/cell";
    $badge = "dashlets/dashlet[class='$sClass']";
    $matches = Nodes($model, "{$cells}[@id='$iCell']/$badge");
    if (
        count(Nodes($model, "$cells/$badge")) !== 1 || count($matches) !== 1
        || (string) $matches[0]->attributes('xsi', true)->type !== 'DashletBadge'
        || (int) $matches[0]->rank !== $iRank
    ) {
        Assert::fail("Unexpected Cloud infrastructure badge for $sClass in cell $iCell at rank $iRank.");
    }
}
