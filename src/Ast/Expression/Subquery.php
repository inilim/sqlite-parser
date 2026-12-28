<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Expression;

use Inilim\SqliteParser\Ast\Expression;
use Inilim\SqliteParser\Ast\Statement;

final class Subquery extends Expression
{
    public function __construct(
        public readonly Statement $query,
    ) {
        parent::__construct();
    }
}
