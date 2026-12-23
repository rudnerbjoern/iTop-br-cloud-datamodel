<?php

/**
 * Compare one-hop native impact and dependency results with the expected fixture objects.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use DBObject;
use MetaModel;
use RuntimeException;

/**
 * Retrieve ordered link IDs. iTop can return the same key as a string or integer.
 *
 * @return list<string>
 * @throws \RuntimeException If a required fixture or installed model assertion fails.
 */
function LinkedIds(DBObject $owner, string $sList, string $sColumn = 'id'): array
{
    $links = $owner->Get($sList);
    if (!$links instanceof \ormLinkSet) {
        throw new RuntimeException("Expected $sList to be a linked set.");
    }
    return array_map('strval', $links->GetColumnAsArray($sColumn, false));
}

/**
 * Compare the one-hop impacts graph with the expected objects of a single class.
 *
 * @param DBObject $source Object from which to traverse the impacts relation.
 * @param bool $bDown True for downstream impacts, false for upstream dependencies.
 * @param string $sClass Class whose objects are compared in the resulting graph.
 * @param list<DBObject> $aExpected Expected neighbours of that class, in any order.
 * @return void
 * @throws RuntimeException If the actual and expected sets of neighbour IDs differ.
 */
function AssertImpactNeighbours(DBObject $source, bool $bDown, string $sClass, array $aExpected): void
{
    $graph = $bDown ? MetaModel::GetRelatedObjectsDown('impacts', [$source], 1)
        : MetaModel::GetRelatedObjectsUp('impacts', [$source], 1);
    $ids =
        /**
         * Extract an object's integer ID for the graph comparison.
         *
         * @param DBObject $object Expected or observed neighbour of the routing fixture.
         * @return int Persistent iTop object ID.
         */
        static fn (DBObject $object): int => (int) $object->GetKey();
    $actualIds = array_map($ids, $graph->GetObjectsByClass()[$sClass] ?? []);
    $expectedIds = array_map($ids, $aExpected);
    sort($actualIds);
    sort($expectedIds);
    if ($actualIds !== $expectedIds) {
        throw new RuntimeException("Unexpected $sClass impact neighbours of ".$source->GetName().'.');
    }
}

/**
 * Check both directions of a native impact edge between two concrete classes.
 * @throws \RuntimeException If a required fixture or installed model assertion fails.
 */
function AssertDirectImpact(DBObject $parent, DBObject $child): void
{
    AssertImpactNeighbours($parent, true, get_class($child), [$child]);
    AssertImpactNeighbours($child, false, get_class($parent), [$parent]);
}


/**
 * Compare the one-hop Cloud and CloudNetworkResource neighbours of a fixture by ID.
 *
 * @param \DBObject $source Object from which to traverse the native impacts relation.
 * @param bool $bDown True to follow downstream impacts, false to follow upstream dependencies.
 * @param list<\DBObject> $aExpected Expected neighbours in that direction, in any order.
 * @return void
 * @throws RuntimeException If the actual and expected sets of neighbour IDs differ.
 */
function AssertNetworkNeighbours(\DBObject $source, bool $bDown, array $aExpected): void
{
    $graph = $bDown ? MetaModel::GetRelatedObjectsDown('impacts', [$source], 1)
        : MetaModel::GetRelatedObjectsUp('impacts', [$source], 1);
    $actual = [];
    foreach ($graph->GetObjectsByClass() as $objects) {
        foreach ($objects as $object) {
            if (
                ($object instanceof \CloudNetworkResource || $object instanceof \Cloud)
                && $object->GetKey() !== $source->GetKey()
            ) {
                $actual[] = (int) $object->GetKey();
            }
        }
    }
    $ids = array_map(
        /**
         * Extract the integer ID of an expected Cloud neighbour.
         *
         * @param \DBObject $object Expected object in the one-hop impacts graph.
         * @return int Persistent iTop object ID.
         */
        static fn ($object): int => (int) $object->GetKey(),
        $aExpected
    );
    sort($actual);
    sort($ids);
    if ($ids !== $actual) {
        throw new RuntimeException('Unexpected network neighbours for '.$source->GetName().' ('.($bDown ? 'down' : 'up').').');
    }
}
