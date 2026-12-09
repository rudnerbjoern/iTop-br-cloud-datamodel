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
function assertIdentity(SimpleXMLElement $node, array $keys): void
{
    foreach (['reconciliation', "uniqueness_rules/rule[is_blocking='true']"] as $path) {
        $codes = array_map('strval', $node->xpath("properties/$path/attributes/attribute/@id"));
        if ($codes !== $keys) {
            throw new RuntimeException("Unexpected $path for {$node['id']}.");
        }
    }
}

/**
 * Check a class badge at its expected rank in the Cloud infrastructure dashboard.
 *
 * @param SimpleXMLElement $model Module XML declaring the badge.
 * @param string $class Class opened by the badge.
 * @param int $cell Dashboard cell containing the badge.
 * @param int $rank Display order within that cell, including optional module contributions.
 * @throws RuntimeException When a badge is duplicated, misplaced or has the wrong type or rank.
 */
function assertDashboardBadge(SimpleXMLElement $model, string $class, int $cell, int $rank): void
{
    $cells = "menus/menu[@id='CloudInfrastructure']/definition/cells/cell";
    $badge = "dashlets/dashlet[class='$class']";
    $matches = $model->xpath("{$cells}[@id='$cell']/$badge");
    if (count($model->xpath("$cells/$badge")) !== 1 || count($matches) !== 1
        || (string) $matches[0]->attributes('xsi', true)->type !== 'DashletBadge'
        || (int) $matches[0]->rank !== $rank) {
        throw new RuntimeException("Unexpected Cloud infrastructure badge for $class in cell $cell at rank $rank.");
    }
}
