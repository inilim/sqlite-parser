<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Statement;

use Inilim\SqliteParser\Ast\Node;

final class TriggerEventInfo extends Node
{
    /**
     * @param list<string> $updateOf
     */
    public function __construct(
        public readonly string $event,
        public readonly array $updateOf = [],
    ) {
        parent::__construct();
    }
}
