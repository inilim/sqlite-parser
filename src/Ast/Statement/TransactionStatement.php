<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Statement;

use Inilim\SqliteParser\Ast\Statement;

final class TransactionStatement extends Statement
{
    public function __construct(
        public readonly string $type,
        public readonly string $mode = '',
        public readonly ?string $name = null,
        public readonly bool $toSavepoint = false,
    ) {
        parent::__construct();
    }
}
