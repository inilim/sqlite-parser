<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Statement;

use Inilim\SqliteParser\Ast\Node;

final class ForeignKeyAction extends Node
{
    public function __construct(
        public readonly string $type,
        public readonly string $action,
    ) {
        parent::__construct();
    }
}
