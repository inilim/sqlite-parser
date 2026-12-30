<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Statement;

use Inilim\SqliteParser\Ast\Expression;
use Inilim\SqliteParser\Ast\Node;

final class TableConstraint extends Node
{
    /**
     * @param list<string>|null $columns
     */
    public function __construct(
        public readonly string $type,
        public readonly ?string $name = null,
        public readonly ?array $columns = null,
        public readonly ?Expression $expression = null,
        public readonly ?ForeignKeyClause $foreignKey = null,
        public readonly ?string $conflictAction = null,
    ) {
        parent::__construct();
    }
}
