<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Expression;

use Inilim\SqliteParser\Ast\Expression;

/**
 * @api
 */
final class Parameter extends Expression
{
    public function __construct(
        public readonly string $name,
    ) {
        parent::__construct();
    }
}
