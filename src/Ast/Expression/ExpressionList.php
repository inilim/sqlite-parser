<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Expression;

use Inilim\SqliteParser\Ast\Node;

/**
 * @property-read list<\Inilim\SqliteParser\Ast\Expression> $items
 */
final class ExpressionList extends Node
{
    /**
     * @param list<\Inilim\SqliteParser\Ast\Expression> $items
     */
    public function __construct(
        public readonly array $items,
    ) {
        parent::__construct();
    }
}
