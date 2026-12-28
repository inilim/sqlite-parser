<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Traversal;

use Inilim\SqliteParser\Ast\Node;
use ReflectionObject;
use ReflectionProperty;

final class NodeTransformer
{
    /** @var \Closure(Node): ?Node */
    private \Closure $transformer;

    /**
     * @param \Closure(Node): ?Node $transformer
     */
    public function __construct(\Closure $transformer)
    {
        $this->transformer = $transformer;
    }

    public function transform(Node $root): ?Node
    {
        return $this->processNode($root);
    }

    private function processNode(Node $node): ?Node
    {
        $node = $this->rebuildChildren($node);

        return ($this->transformer)($node);
    }

    private function rebuildChildren(Node $node): Node
    {
        $ref = new ReflectionObject($node);
        $overrides = [];

        foreach ($ref->getProperties(ReflectionProperty::IS_PUBLIC) as $prop) {
            if (!$prop->isInitialized($node)) {
                continue;
            }

            $name = $prop->getName();
            $value = $prop->getValue($node);

            $newValue = $this->transformValue($value, $prop, $name);
            if ($newValue !== $value) {
                $overrides[$name] = $newValue;
            }
        }

        if ($overrides === []) {
            return $node;
        }

        return NodeCloner::with($node, $overrides);
    }

    private function transformValue(mixed $value, ?ReflectionProperty $prop, string $propName): mixed
    {
        if ($value instanceof Node) {
            $new = $this->processNode($value);

            if ($new === $value) {
                return $value;
            }

            if ($new === null) {
                if ($prop !== null) {
                    $type = $prop->getType();
                    $nullable = $type === null || $type->allowsNull();
                    if (!$nullable) {
                        throw new \LogicException(sprintf(
                            'Cannot delete required property %s::$%s — delete the parent node instead.',
                            $prop->getDeclaringClass()->getName(),
                            $propName,
                        ));
                    }
                }

                return null;
            }

            return $new;
        }

        if (is_array($value)) {
            $isList = array_is_list($value);
            $result = [];
            $changed = false;

            foreach ($value as $key => $item) {
                $new = $this->transformValue($item, null, $propName);

                if ($new === null && $item !== null) {
                    $changed = true;
                    continue;
                }

                if ($new !== $item) {
                    $changed = true;
                }

                if ($isList) {
                    $result[] = $new;
                } else {
                    $result[$key] = $new;
                }
            }

            return $changed ? $result : $value;
        }

        return $value;
    }
}
