<?php

/**
 * Assert identities and navigation entries declared in the XML model.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use RuntimeException;
use SimpleXMLElement;

/** Check reconciliation and blocking uniqueness against the same ordered attribute codes. */
function AssertIdentity(SimpleXMLElement $node, array $aKeys): void
{
    foreach (['reconciliation', "uniqueness_rules/rule[is_blocking='true']"] as $path) {
        $codes = array_map('strval', $node->xpath("properties/$path/attributes/attribute/@id"));
        if ($codes !== $aKeys) {
            throw new RuntimeException("Unexpected $path for {$node['id']}.");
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
 * @throws RuntimeException When a badge is duplicated, misplaced or has the wrong type or rank.
 */
function AssertDashboardBadge(SimpleXMLElement $model, string $sClass, int $iCell, int $iRank): void
{
    $cells = "menus/menu[@id='CloudInfrastructure']/definition/cells/cell";
    $badge = "dashlets/dashlet[class='$sClass']";
    $matches = $model->xpath("{$cells}[@id='$iCell']/$badge");
    if (
        count($model->xpath("$cells/$badge")) !== 1 || count($matches) !== 1
        || (string) $matches[0]->attributes('xsi', true)->type !== 'DashletBadge'
        || (int) $matches[0]->rank !== $iRank
    ) {
        throw new RuntimeException("Unexpected Cloud infrastructure badge for $sClass in cell $iCell at rank $iRank.");
    }
}
