<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Statement;

use Inilim\SqliteParser\Ast\Expression;
use Inilim\SqliteParser\Ast\Statement;

final class PragmaStatement extends Statement
{
    public function __construct(
        public readonly string $name,
        public readonly ?Expression $value = null,
        public readonly ?string $schema = null,
    ) {
        parent::__construct();
    }
}
