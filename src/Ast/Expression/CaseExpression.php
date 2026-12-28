<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast\Expression;

use Inilim\SqliteParser\Ast\Expression;

/**
 * @property-read ?Expression      $subject
 * @property-read list<WhenClause> $whens
 * @property-read ?Expression      $else
 */
final class CaseExpression extends Expression
{
    /**
     * @param list<WhenClause> $whens
     */
    public function __construct(
        public readonly ?Expression $subject,
        public readonly array $whens,
        public readonly ?Expression $else,
    ) {
        parent::__construct();
    }
}
