<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Statement;

use Inilim\SqliteParser\Ast\Node;

/**
 * Внутренний узел-обёртка для секции `LIMIT ... [OFFSET ...]`.
 *
 * Барьер против unwrap-флаттенинга phplrt: если бы правило `LimitClause`
 * возвращало голый ассоциативный массив, он мог бы «развернуться» в
 * `$children` родителя (`SelectStatement`/`CompoundSelect`) и потерять ключи.
 *
 * В итоговом AST не хранится: `SelectStatement`/`CompoundSelect`
 * раскладывают его в массив `['limit' => int, 'offset' => ?int]`.
 *
 * @internal
 */
final class LimitClause extends Node
{
    public function __construct(
        public readonly int $limit,
        public readonly ?int $offset = null,
    ) {
        parent::__construct();
    }
}