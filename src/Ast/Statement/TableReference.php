<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Statement;

use Inilim\SqliteParser\Ast\Node;
use Inilim\SqliteParser\Ast\Statement;

final class TableReference extends Node
{
    /**
     * @param list<string>|null $columnAliases
     */
    public function __construct(
        public readonly ?string $name = null,
        public readonly ?string $alias = null,
        public readonly ?Statement $subquery = null,
        public readonly ?array $columnAliases = null,
    ) {
        parent::__construct();
    }
}
