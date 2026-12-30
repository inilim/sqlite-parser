<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Expression;

use Inilim\SqliteParser\Ast\Expression;
use Inilim\SqliteParser\Ast\Node;

/**
 * @internal
 */
final class FilterClause extends Node
{
    public function __construct(
        public readonly Expression $expression,
    ) {
        parent::__construct();
    }
}
