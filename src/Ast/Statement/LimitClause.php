<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Statement;

use Inilim\SqliteParser\Ast\Expression;
use Inilim\SqliteParser\Ast\Node;

/**
 * @internal
 */
final class LimitClause extends Node
{
    public function __construct(
        public readonly int|Expression $limit,
        public readonly int|Expression|null $offset = null,
    ) {
        parent::__construct();
    }
}
