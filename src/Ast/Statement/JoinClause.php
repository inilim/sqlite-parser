<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Statement;

use Inilim\SqliteParser\Ast\Expression;
use Inilim\SqliteParser\Ast\Node;

final class JoinClause extends Node
{
    /**
     * @param list<string>|null $using
     */
    public function __construct(
        public readonly string $type,
        public readonly TableReference $table,
        public readonly ?Expression $on = null,
        public readonly ?array $using = null,
        public readonly bool $natural = false,
    ) {
        parent::__construct();
    }
}
