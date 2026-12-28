<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Expression;

use Inilim\SqliteParser\Ast\Expression;

/**
 * Постфиксное выражение COLLATE: `expr COLLATE collation_name`.
 *
 * В SQLite COLLATE — постфиксный оператор очень высокого приоритета
 * (выше `+ - * /`, `||`, `->`). Работает в любом выражении:
 *
 *   - `SELECT x COLLATE NOCASE`
 *   - `WHERE x COLLATE NOCASE = 'a'`
 *   - `ORDER BY name COLLATE NOCASE ASC`
 *   - `GROUP BY x COLLATE NOCASE`
 *   - `CREATE INDEX idx ON t (x COLLATE NOCASE)`
 *
 * @api
 */
final class CollateExpression extends Expression
{
    public function __construct(
        public readonly Expression $expression,
        public readonly string $collation,
    ) {
        parent::__construct();
    }
}