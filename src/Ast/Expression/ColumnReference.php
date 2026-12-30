<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Expression;

use Inilim\SqliteParser\Ast\Expression;

/**
 * @api
 */
final class ColumnReference extends Expression
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $table = null,
        public readonly bool $quoted = false,
        public readonly bool $tableQuoted = false,
    ) {
        parent::__construct();
    }
}
