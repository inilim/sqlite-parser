<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Statement;

use Inilim\SqliteParser\Ast\Node;

final class FrameSpec extends Node
{
    public function __construct(
        public readonly string $unit,
        public readonly FrameBound $start,
        public readonly ?FrameBound $end = null,
    ) {
        parent::__construct();
    }
}
