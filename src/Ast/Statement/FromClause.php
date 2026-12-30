<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Statement;

use Inilim\SqliteParser\Ast\Node;

final class FromClause extends Node
{
    /**
     * @param list<JoinClause> $joins
     */
    public function __construct(
        public readonly TableReference $base,
        public readonly array $joins = [],
    ) {
        parent::__construct();
    }
}
