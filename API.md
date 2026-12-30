# API inilim/sqlite-parser

Ниже перечислены классы пакета. Публичные классы образуют документированный
API; служебные классы перечислены отдельно и не гарантируют стабильность
между версиями.

## Парсинг

### `Inilim\SqliteParser\Parser`

- `Parser` — фасад для разбора SQL-строки в `Ast\Script`.
- `SqliteParser` — сгенерированный низкоуровневый парсер phplrt; принимает
  `Phplrt\Contracts\Source\ReadableInterface`.

## AST

### `Inilim\SqliteParser\Ast`

- `Script` — корневой узел скрипта; хранит `statements` и `attributes`.
- `Node` — базовый узел, реализует `JsonSerializable`.
- `Statement` — абстрактный базовый класс инструкций.
- `Expression` — абстрактный базовый класс выражений.

### `Inilim\SqliteParser\Ast\Expression`

- `BetweenExpression` — `expr [NOT] BETWEEN lower AND upper`.
- `BinaryOperation` — бинарная операция.
- `CaseExpression` — `CASE ... WHEN ... THEN ... ELSE ... END`.
- `CastExpression` — `CAST(expr AS type)`.
- `CollateExpression` — постфиксный `COLLATE collation`.
- `ColumnReference` — ссылка на колонку; поля `quoted` и `tableQuoted`
  сохраняют признак двойных кавычек для DQS.
- `FunctionCall` — вызов функции; опциональная FILTER-клауза
  `FILTER (WHERE ...)` (SQLite 3.30+).
- `InExpression` — `expr [NOT] IN (...)`.
- `IsNullExpression` — `expr IS [NOT] NULL`.
- `LikeExpression` — `LIKE` / `GLOB` (включая `NOT`).
- `Literal` — литерал (`int`, `float`, `string`, `null`, `bool`, `parameter`).
- `Parameter` — именованный плейсхолдер `{name}`.
- `Star` — `*`.
- `Subquery` — подзапрос (в том числе после `EXISTS`).
- `UnaryOperation` — унарная операция.
- `WhenClause` — пара `WHEN ... THEN ...` внутри `CASE`.
- `WindowFunction` — вызов функции с `OVER (...)` или именованным окном.
- `ExpressionList` — служебный список выражений.

### `Inilim\SqliteParser\Ast\Statement`

Публичные инструкции:

- `SelectStatement` — `SELECT`.
- `CompoundSelect` — `UNION` / `INTERSECT` / `EXCEPT`.
- `InsertStatement` — `INSERT`.
- `UpdateStatement` — `UPDATE`.
- `DeleteStatement` — `DELETE`.
- `CreateTableStatement` — `CREATE TABLE`.
- `CreateIndexStatement` — `CREATE INDEX`.
- `CreateViewStatement` — `CREATE VIEW`.
- `CreateTriggerStatement` — `CREATE TRIGGER`.
- `AlterTableStatement` — `ALTER TABLE`.
- `DropStatement` — `DROP`.
- `PragmaStatement` — `PRAGMA`.
- `AttachStatement` — `ATTACH`.
- `DetachStatement` — `DETACH`.
- `TransactionStatement` — `BEGIN` / `COMMIT` / `END` / `ROLLBACK`.
- `SavepointStatement` — `SAVEPOINT` / `RELEASE`.
- `ExplainStatement` — `EXPLAIN` / `EXPLAIN QUERY PLAN`.
- `EmptyStatement` — пустая инструкция (`;`).

Публичные вспомогательные AST-узлы:

- `Assignment` — присваивание `column = expr`.
- `ColumnConstraint` — ограничение колонки.
- `ColumnDefinition` — определение колонки.
- `CommonTableExpression` — элемент CTE.
- `ForeignKeyClause` — ссылка `REFERENCES`.
- `FrameBound` — граница рамки окна.
- `FrameSpec` — рамка окна (`ROWS` / `RANGE`).
- `GroupByClause` — секция `GROUP BY`.
- `JoinClause` — элемент `JOIN`.
- `OrderBy` — элемент `ORDER BY`.
- `ResultColumn` — элемент списка выборки.
- `ReturningClause` — секция `RETURNING`.
- `TableConstraint` — табличное ограничение.
- `TableReference` — ссылка на таблицу или подзапрос в `FROM`.
- `UpsertClause` — секция `ON CONFLICT`.
- `WindowSpecification` — спецификация окна `OVER (...)`.
- `WithClause` — секция `WITH`.

Служебные AST-узлы (не являются стабильным публичным API):

- `AssignmentList`
- `ForeignKeyAction`
- `FromClause`
- `HavingClause`
- `IdentListWrapper`
- `InsertDefaultBody`
- `InsertValuesBody`
- `JoinConstraint`
- `LimitClause` (`@internal`)
- `OrderByList`
- `ResultColumnList`
- `TableOptions`
- `TriggerBody`
- `TriggerEventInfo`
- `WhereClause`

## Печать

### `Inilim\SqliteParser\Printer`

- `SqlPrinter` — печать AST обратно в SQL.
- `NodeDumper` — человекочитаемый дамп AST.

## Resolver

### `Inilim\SqliteParser\Resolver`

- `SchemaProvider` — интерфейс провайдера схемы.
- `ArraySchema` — реализация схемы на массиве.
- `ColumnResolver` — определение имён выходных колонок.

## Traversal

### `Inilim\SqliteParser\Traversal`

- `NodeChildExtractor` — получение прямых дочерних узлов.
- `NodeCloner` — клонирование узла с переопределениями.
- `NodeFinder` — поиск узлов по классу или предикату.
- `NodeTransformer` — замена и удаление узлов.
- `NodeTraverser` — обход дерева с посетителями.
- `NodeVisitor` — базовый посетитель.

## Внутренние классы

### `Inilim\SqliteParser\Grammar`

- `Reducers` (`@internal`) — вспомогательные операции для редукторов грамматики.