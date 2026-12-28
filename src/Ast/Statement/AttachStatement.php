<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Statement;

use Inilim\SqliteParser\Ast\Expression;
use Inilim\SqliteParser\Ast\Statement;

final class AttachStatement extends Statement
{
    public function __construct(
        public readonly Expression $expression,
        public readonly string $schemaName,
    ) {
        parent::__construct();
    }
}
