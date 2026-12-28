<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast;

use JsonSerializable;
use ReflectionObject;
use ReflectionProperty;

abstract class Node implements JsonSerializable
{
    public function __construct() {}

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        $reflection = new ReflectionObject($this);

        /** @var array<string, mixed> $vars */
        $vars = [];

        foreach ($reflection->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            if (!$property->isInitialized($this)) {
                continue;
            }

            $vars[$property->getName()] = $property->getValue($this);
        }

        return $vars;
    }
}
