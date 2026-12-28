<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Expression;

use Inilim\SqliteParser\Ast\Expression;
use Inilim\SqliteParser\Ast\Node;

final class WhenClause extends Node
{
    public function __construct(
        public readonly Expression $when,
        public readonly Expression $then,
    ) {
        parent::__construct();
    }
}
