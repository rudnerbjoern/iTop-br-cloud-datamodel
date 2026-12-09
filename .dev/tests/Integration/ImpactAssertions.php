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
 * Compare the one-hop impacts graph with the expected objects of a single class.
 *
 * @param DBObject $source Object from which to traverse the impacts relation.
 * @param bool $down True for downstream impacts, false for upstream dependencies.
 * @param string $class Class whose objects are compared in the resulting graph.
 * @param list<DBObject> $expected Expected neighbours of that class, in any order.
 * @return void
 * @throws RuntimeException If the actual and expected sets of neighbour IDs differ.
 */
function assertImpactNeighbours(DBObject $source, bool $down, string $class, array $expected): void
{
    $graph = $down ? MetaModel::GetRelatedObjectsDown('impacts', [$source], 1)
        : MetaModel::GetRelatedObjectsUp('impacts', [$source], 1);
    $ids =
        /**
         * Extract an object's integer ID for the graph comparison.
         *
         * @param DBObject $object Expected or observed neighbour of the routing fixture.
         * @return int Persistent iTop object ID.
         */
        static fn (DBObject $object): int => (int) $object->GetKey();
    $actualIds = array_map($ids, $graph->GetObjectsByClass()[$class] ?? []);
    $expectedIds = array_map($ids, $expected);
    sort($actualIds);
    sort($expectedIds);
    if ($actualIds !== $expectedIds) {
        throw new RuntimeException("Unexpected $class impact neighbours of " . $source->GetName() . '.');
    }
}

/** Check both directions of a native impact edge between two concrete classes. */
function assertDirectImpact(DBObject $parent, DBObject $child): void
{
    assertImpactNeighbours($parent, true, get_class($child), [$child]);
    assertImpactNeighbours($child, false, get_class($parent), [$parent]);
}


/**
 * Compare the one-hop Cloud and CloudNetworkResource neighbours of a fixture by ID.
 *
 * @param \DBObject $source Object from which to traverse the native impacts relation.
 * @param bool $down True to follow downstream impacts, false to follow upstream dependencies.
 * @param list<\DBObject> $expected Expected neighbours in that direction, in any order.
 * @return void
 * @throws RuntimeException If the actual and expected sets of neighbour IDs differ.
 */
function assertNetworkNeighbours(\DBObject $source, bool $down, array $expected): void
{
    $graph = $down ? MetaModel::GetRelatedObjectsDown('impacts', [$source], 1)
        : MetaModel::GetRelatedObjectsUp('impacts', [$source], 1);
    $actual = [];
    foreach ($graph->GetObjectsByClass() as $objects) {
        foreach ($objects as $object) {
            if (($object instanceof \CloudNetworkResource || $object instanceof \Cloud)
                && $object->GetKey() !== $source->GetKey()) {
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
        $expected
    );
    sort($actual);
    sort($ids);
    if ($ids !== $actual) {
        throw new RuntimeException('Unexpected network neighbours for ' . $source->GetName() . ' (' . ($down ? 'down' : 'up') . ').');
    }
}
