<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Statement;

use Inilim\SqliteParser\Ast\Expression;
use Inilim\SqliteParser\Ast\Node;

final class ColumnConstraint extends Node
{
    public function __construct(
        public readonly string $type,
        public readonly ?Expression $expression = null,
        public readonly ?string $value = null,
        public readonly ?ForeignKeyClause $foreignKey = null,
        public readonly ?string $conflictAction = null,
        public readonly bool $autoincrement = false,
        public readonly ?bool $asc = null,
    ) {
        parent::__construct();
    }
}
