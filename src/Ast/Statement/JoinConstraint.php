<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Statement;

use Inilim\SqliteParser\Ast\Expression;
use Inilim\SqliteParser\Ast\Node;

final class JoinConstraint extends Node
{
    /**
     * @param list<string>|null $using
     */
    public function __construct(
        public readonly ?Expression $on = null,
        public readonly ?array $using = null,
    ) {
        parent::__construct();
    }
}
