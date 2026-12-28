<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Resolver;

interface SchemaProvider
{
    /**
     * @return list<string>|null `null`, если таблица неизвестна.
     */
    public function getTableColumns(string $tableName): ?array;
}
