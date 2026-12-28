<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Expression;

use Inilim\SqliteParser\Ast\Expression;

/**
 * @property-read list<Expression> $arguments
 */
final class FunctionCall extends Expression
{
    /**
     * @param list<Expression> $arguments
     */
    public function __construct(
        public readonly string $name,
        public readonly array $arguments = [],
        public readonly bool $distinct = false,
    ) {
        parent::__construct();
    }
}
