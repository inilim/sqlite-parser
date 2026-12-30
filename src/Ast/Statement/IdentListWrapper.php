<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Statement;

use Inilim\SqliteParser\Ast\Node;

final class IdentListWrapper extends Node
{
    /**
     * @param list<string> $items
     */
    public function __construct(
        public readonly array $items,
    ) {
        parent::__construct();
    }
}
