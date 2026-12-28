<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Resolver;

use Inilim\SqliteParser\Ast\Script;
use Inilim\SqliteParser\Ast\Statement\CreateTableStatement;

final class ArraySchema implements SchemaProvider
{
    /** @var array<string, list<string>> */
    private readonly array $tables;

    /**
     * @param array<string, list<string>> $tables
     */
    public function __construct(array $tables = [])
    {
        $this->tables = $tables;
    }

    /**
     * @param list<CreateTableStatement> $statements
     */
    public static function fromCreateStatements(array $statements): self
    {
        $tables = [];
        foreach ($statements as $stmt) {
            $columns = [];
            foreach ($stmt->columns as $column) {
                $columns[] = $column->name;
            }
            $tables[$stmt->table] = $columns;
        }

        return new self($tables);
    }

    public static function fromScript(Script $script): self
    {
        $createStatements = [];
        foreach ($script->statements as $statement) {
            if ($statement instanceof CreateTableStatement) {
                $createStatements[] = $statement;
            }
        }

        return self::fromCreateStatements($createStatements);
    }

    public function getTableColumns(string $tableName): ?array
    {
        return $this->tables[$tableName] ?? null;
    }

    /**
     * @param list<string> $columns
     */
    public function addTable(string $tableName, array $columns): self
    {
        $tables = $this->tables;
        $tables[$tableName] = $columns;

        return new self($tables);
    }

    /**
     * @return array<string, list<string>>
     */
    public function toArray(): array
    {
        return $this->tables;
    }

    function merge(ArraySchema $schema): self
    {
        return new self(\array_merge($this->tables, $schema->tables));
    }

    static function mergeFrom(ArraySchema ...$schemas): self
    {
        $tables = [];
        foreach ($schemas as $schema) {
            $tables = \array_merge($tables, $schema->tables);
        }

        return new self($tables);
    }
}
