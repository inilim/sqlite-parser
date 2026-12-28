<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Traversal;

use Inilim\SqliteParser\Ast\Node;
use ReflectionObject;
use ReflectionProperty;

final class NodeChildExtractor
{
    /**
     * @return list<Node>
     */
    public static function children(Node $node): array
    {
        $result = [];

        $ref = new ReflectionObject($node);
        foreach ($ref->getProperties(ReflectionProperty::IS_PUBLIC) as $prop) {
            if (!$prop->isInitialized($node)) {
                continue;
            }
            $value = $prop->getValue($node);
            self::collect($value, $result);
        }

        return $result;
    }

    public static function hasNodes(mixed $value): bool
    {
        if ($value instanceof Node) {
            return true;
        }
        if (is_array($value)) {
            foreach ($value as $item) {
                if (self::hasNodes($item)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param list<Node> $out
     */
    private static function collect(mixed $value, array &$out): void
    {
        if ($value instanceof Node) {
            $out[] = $value;
            return;
        }
        if (is_array($value)) {
            foreach ($value as $item) {
                self::collect($item, $out);
            }
        }
    }
}
