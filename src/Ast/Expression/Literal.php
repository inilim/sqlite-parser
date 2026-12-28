<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Expression;

use Inilim\SqliteParser\Ast\Expression;

final class Literal extends Expression
{
    public function __construct(
        public readonly mixed $value,
        public readonly string $kind,
    ) {
        parent::__construct();
    }
}
