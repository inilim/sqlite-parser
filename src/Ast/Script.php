<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast;

use JsonSerializable;

class Script implements JsonSerializable
{
    /**
     * @var list<Statement>
     */
    public array $statements;

    /**
     * @var array{statements: list<Statement>}
     */
    public array $attributes;

    /**
     * @param list<Statement> $statements
     */
    public function __construct(array $statements = [])
    {
        $this->statements = $statements;
        $this->attributes = ['statements' => $statements];
    }

    /**
     * @return array{statements: list<Statement>}
     */
    public function jsonSerialize(): array
    {
        return $this->attributes;
    }
}
