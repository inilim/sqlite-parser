<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Statement;

use Inilim\SqliteParser\Ast\Expression;
use Inilim\SqliteParser\Ast\Statement;

final class SelectStatement extends Statement
{
    /**
     * @param list<ResultColumn> $columns
     * @param list<JoinClause>   $joins
     * @param list<OrderBy>|null $orderBy
     * @param array{limit:int|Expression,offset:int|Expression|null}|null $limit
     */
    public function __construct(
        public readonly array $columns,
        public readonly bool $distinct = false,
        public readonly ?TableReference $from = null,
        public readonly array $joins = [],
        public readonly ?Expression $where = null,
        public readonly ?GroupByClause $groupBy = null,
        public readonly ?Expression $having = null,
        public readonly ?WithClause $with = null,
        public readonly ?array $orderBy = null,
        public readonly ?array $limit = null,
    ) {
        parent::__construct();
    }
}
