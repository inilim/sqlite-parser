<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Traversal;

use Inilim\SqliteParser\Ast\Node;
use ReflectionClass;

final class NodeCloner
{
    /**
     * @param array<string, mixed> $overrides
     */
    public static function with(Node $node, array $overrides): Node
    {
        $ref = new ReflectionClass($node);
        $ctor = $ref->getConstructor();

        if ($ctor === null) {
            throw new \RuntimeException('Node has no constructor: ' . $ref->getName());
        }

        $args = [];
        foreach ($ctor->getParameters() as $param) {
            $name = $param->getName();
            $args[] = array_key_exists($name, $overrides)
                ? $overrides[$name]
                : $node->$name;
        }

        return $ref->newInstanceArgs($args);
    }
}
