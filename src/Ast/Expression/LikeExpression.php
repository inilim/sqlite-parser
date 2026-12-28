<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Expression;

use Inilim\SqliteParser\Ast\Expression;

final class LikeExpression extends Expression
{
    public function __construct(
        public readonly Expression $expression,
        public readonly Expression $pattern,
        public readonly bool $not = false,
        public readonly bool $glob = false,
    ) {
        parent::__construct();
    }
}
