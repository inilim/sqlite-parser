<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Expression;

use Inilim\SqliteParser\Ast\Expression;

/**
 * Ссылка на колонку (опционально квалифицированную именем таблицы).
 *
 * Флаги $quoted и $tableQuoted сохраняют информацию о том, что
 * соответствующий идентификатор был записан в двойных кавычках.
 * Для SQLite это важно из-за DQS (double-quoted string literal fallback):
 * `"paid"` при отсутствии колонки `paid` трактуется как строка, тогда как
 * без кавычек `paid` — всегда ссылка на колонку.
 *
 * @api
 */
final class ColumnReference extends Expression
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $table = null,
        public readonly bool $quoted = false,
        public readonly bool $tableQuoted = false,
    ) {
        parent::__construct();
    }
}