<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Statement;

use Inilim\SqliteParser\Ast\Expression;
use Inilim\SqliteParser\Ast\Node;

final class FrameBound extends Node
{
    public function __construct(
        public readonly string $type,
        public readonly ?Expression $expression = null,
    ) {
        parent::__construct();
    }
}
