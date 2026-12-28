<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Expression;

use Inilim\SqliteParser\Ast\Expression;

/**
 * @api
 */
final class CollateExpression extends Expression
{
    public function __construct(
        public readonly Expression $expression,
        public readonly string $collation,
    ) {
        parent::__construct();
    }
}
