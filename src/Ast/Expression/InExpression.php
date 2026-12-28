<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Expression;

use Inilim\SqliteParser\Ast\Expression;
use Inilim\SqliteParser\Ast\Statement;

/**
 * @property-read list<Expression> $list
 */
final class InExpression extends Expression
{
    /**
     * @param list<Expression> $list
     */
    public function __construct(
        public readonly Expression $expression,
        public readonly array $list = [],
        public readonly bool $not = false,
        public readonly ?Statement $subquery = null,
    ) {
        parent::__construct();
    }
}
