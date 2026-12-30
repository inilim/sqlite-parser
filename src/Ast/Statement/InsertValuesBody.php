<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Statement;

use Inilim\SqliteParser\Ast\Node;

final class InsertValuesBody extends Node
{
    /**
     * @param list<list<\Inilim\SqliteParser\Ast\Expression>> $rows
     */
    public function __construct(
        public readonly array $rows,
    ) {
        parent::__construct();
    }
}
