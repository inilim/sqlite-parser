<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Expression;

use Inilim\SqliteParser\Ast\Expression;

/**
 * Именованный плейсхолдер `{name}` (синтаксис inilim/ipdo).
 *
 * Например, `WHERE age > {min_age}` — параметр с именем `min_age`.
 * Анонимный `?` по-прежнему представляется как `Literal('?', 'parameter')`.
 *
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