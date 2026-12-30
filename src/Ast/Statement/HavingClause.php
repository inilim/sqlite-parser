<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Statement;

use Inilim\SqliteParser\Ast\Expression;
use Inilim\SqliteParser\Ast\Node;

final class HavingClause extends Node
{
    public function __construct(
        public readonly Expression $expression,
    ) {
        parent::__construct();
    }
}
