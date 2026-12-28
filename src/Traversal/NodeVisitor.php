<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Traversal;

use Inilim\SqliteParser\Ast\Node;

abstract class NodeVisitor
{
    public function enterNode(Node $node): void {}

    public function leaveNode(Node $node): void {}
}
