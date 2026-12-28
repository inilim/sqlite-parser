<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Statement;

use Inilim\SqliteParser\Ast\Node;

/**
 * @property-read list<Assignment> $items
 */
final class AssignmentList extends Node
{
    /**
     * @param list<Assignment> $items
     */
    public function __construct(
        public readonly array $items,
    ) {
        parent::__construct();
    }
}
