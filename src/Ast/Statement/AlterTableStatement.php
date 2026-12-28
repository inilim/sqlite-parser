<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Statement;

use Inilim\SqliteParser\Ast\Statement;

final class AlterTableStatement extends Statement
{
    public function __construct(
        public readonly string $table,
        public readonly string $action,
        public readonly ?string $oldName = null,
        public readonly ?string $newName = null,
        public readonly ?ColumnDefinition $column = null,
    ) {
        parent::__construct();
    }
}
