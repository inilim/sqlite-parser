<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Statement;

use Inilim\SqliteParser\Ast\Expression;
use Inilim\SqliteParser\Ast\Statement;

final class CompoundSelect extends Statement
{
    /**
     * @param list<SelectStatement> $selects
     * @param list<string>          $operators
     * @param list<OrderBy>|null    $orderBy
     * @param array{limit:int|Expression,offset:int|Expression|null}|null $limit
     */
    public function __construct(
        public readonly array $selects,
        public readonly array $operators,
        public readonly ?WithClause $with = null,
        public readonly ?array $orderBy = null,
        public readonly ?array $limit = null,
    ) {
        parent::__construct();
    }
}
