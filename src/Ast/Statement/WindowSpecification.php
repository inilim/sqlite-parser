<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Statement;

use Inilim\SqliteParser\Ast\Expression;
use Inilim\SqliteParser\Ast\Node;

final class WindowSpecification extends Node
{
    /**
     * @param list<Expression>|null $partitionBy
     * @param list<OrderBy>|null    $orderBy
     */
    public function __construct(
        public readonly ?array $partitionBy = null,
        public readonly ?array $orderBy = null,
        public readonly ?FrameSpec $frame = null,
    ) {
        parent::__construct();
    }
}
