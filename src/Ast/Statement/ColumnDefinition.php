<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Statement;

use Inilim\SqliteParser\Ast\Node;

final class ColumnDefinition extends Node
{
    /**
     * @param list<ColumnConstraint> $constraints
     */
    public function __construct(
        public readonly string $name,
        public readonly ?string $type = null,
        public readonly array $constraints = [],
    ) {
        parent::__construct();
    }
}
