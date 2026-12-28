<?php

declare(strict_types=1);

namespace Inilim\Test\Grammar;

use Inilim\SqliteParser\Ast\Expression\BinaryOperation;
use Inilim\SqliteParser\Ast\Expression\ColumnReference;
use Inilim\SqliteParser\Ast\Statement;
use Inilim\SqliteParser\Ast\Statement\SelectStatement;
use Inilim\SqliteParser\Parser\Parser;
use Inilim\SqliteParser\Printer\SqlPrinter;
use Inilim\SqliteParser\Traversal\NodeFinder;
use PHPUnit\Framework\TestCase;

/**
 * Регрессионные тесты DQS (double-quoted string literal fallback) SQLite.
 *
 * SQLite по умолчанию трактует `"paid"` как строковый литерал, если колонки
 * `paid` нет. После печати без кавычек запрос ломается (`no such column`).
 * Парсер должен сохранять признак двойных кавычек в ColumnReference, а
 * SqlPrinter — воспроизводить их.
 *
 * @internal
 */
final class DoubleQuotedDqsTest extends TestCase
{
    private Parser $parser;
    private SqlPrinter $printer;

    protected function setUp(): void
    {
        $this->parser = new Parser();
        $this->printer = new SqlPrinter();
    }

    private function parseStatement(string $sql): Statement
    {
        $script = $this->parser->parse($sql);
        self::assertCount(1, $script->statements, 'скрипт: ' . $sql);

        return $script->statements[0];
    }

    private function assertRoundTrip(string $sql, string $expectedPrinted): void
    {
        $statement = $this->parseStatement($sql);
        $printed = $this->printer->print($statement);

        self::assertSame($expectedPrinted, $printed);

        $reparsed = $this->parseStatement($printed);
        self::assertSame(
            \json_encode($statement, JSON_THROW_ON_ERROR),
            \json_encode($reparsed, JSON_THROW_ON_ERROR),
            'напечатано: ' . $printed,
        );
        self::assertSame($printed, $this->printer->print($reparsed));
    }

    public function testDoubleQuotedIdentifierSetsQuotedFlag(): void
    {
        $statement = $this->parseStatement('SELECT * FROM orders WHERE status = "paid"');
        self::assertInstanceOf(SelectStatement::class, $statement);

        $where = $statement->where;
        self::assertInstanceOf(BinaryOperation::class, $where);
        self::assertInstanceOf(ColumnReference::class, $where->left);
        self::assertSame('status', $where->left->name);
        self::assertFalse($where->left->quoted);
        self::assertInstanceOf(ColumnReference::class, $where->right);
        self::assertSame('paid', $where->right->name);
        self::assertNull($where->right->table);
        self::assertTrue($where->right->quoted);
        self::assertFalse($where->right->tableQuoted);
    }

    public function testUnquotedIdentifierDoesNotSetQuotedFlag(): void
    {
        $statement = $this->parseStatement('SELECT * FROM orders WHERE status = paid');
        self::assertInstanceOf(SelectStatement::class, $statement);

        $where = $statement->where;
        self::assertInstanceOf(BinaryOperation::class, $where);
        self::assertInstanceOf(ColumnReference::class, $where->right);
        self::assertSame('paid', $where->right->name);
        self::assertFalse($where->right->quoted);
    }

    public function testQualifiedColumnReferenceTracksQuotesPerPart(): void
    {
        $statement = $this->parseStatement(
            'SELECT o."status", "o".status, "o"."status" FROM orders o'
        );
        self::assertInstanceOf(SelectStatement::class, $statement);
        self::assertCount(3, $statement->columns);

        $first = $statement->columns[0]->expression;
        self::assertInstanceOf(ColumnReference::class, $first);
        self::assertSame('o', $first->table);
        self::assertSame('status', $first->name);
        self::assertFalse($first->tableQuoted);
        self::assertTrue($first->quoted);

        $second = $statement->columns[1]->expression;
        self::assertInstanceOf(ColumnReference::class, $second);
        self::assertSame('o', $second->table);
        self::assertSame('status', $second->name);
        self::assertTrue($second->tableQuoted);
        self::assertFalse($second->quoted);

        $third = $statement->columns[2]->expression;
        self::assertInstanceOf(ColumnReference::class, $third);
        self::assertSame('o', $third->table);
        self::assertSame('status', $third->name);
        self::assertTrue($third->tableQuoted);
        self::assertTrue($third->quoted);
    }

    public function testPrinterPreservesDoubleQuotesForSimpleIdentifier(): void
    {
        self::assertRoundTrip(
            'SELECT * FROM orders WHERE status = "paid"',
            'SELECT * FROM orders WHERE status = "paid"',
        );
    }

    public function testPrinterKeepsUnquotedSimpleIdentifierUnquoted(): void
    {
        self::assertRoundTrip(
            'SELECT status FROM orders WHERE status = paid',
            'SELECT status FROM orders WHERE status = paid',
        );
    }

    public function testEscapedDoubleQuoteInsideIdentifierRoundTrips(): void
    {
        $statement = $this->parseStatement('SELECT "a""b" FROM t');
        self::assertInstanceOf(SelectStatement::class, $statement);

        $expression = $statement->columns[0]->expression;
        self::assertInstanceOf(ColumnReference::class, $expression);
        self::assertSame('a"b', $expression->name);
        self::assertTrue($expression->quoted);

        self::assertRoundTrip(
            'SELECT "a""b" FROM t',
            'SELECT "a""b" FROM t',
        );
    }

    public function testBacktickAndBracketIdentifiersAreNotTreatedAsDqs(): void
    {
        $statement = $this->parseStatement('SELECT `paid`, [paid] FROM t');
        self::assertInstanceOf(SelectStatement::class, $statement);
        self::assertCount(2, $statement->columns);

        $first = $statement->columns[0]->expression;
        $second = $statement->columns[1]->expression;
        self::assertInstanceOf(ColumnReference::class, $first);
        self::assertInstanceOf(ColumnReference::class, $second);
        self::assertSame('paid', $first->name);
        self::assertSame('paid', $second->name);
        self::assertFalse($first->quoted);
        self::assertFalse($second->quoted);

        $printed = $this->printer->print($statement);
        self::assertSame('SELECT paid, paid FROM t', $printed);
    }

    public function testDqsUnionCategoryExampleSurvivesPrint(): void
    {
        self::assertRoundTrip(
            'SELECT "category", name FROM categories UNION SELECT "category", name FROM categories_archive',
            'SELECT "category", name FROM categories UNION SELECT "category", name FROM categories_archive',
        );
    }

    public function testDqsCaseExampleSurvivesPrint(): void
    {
        self::assertRoundTrip(
            'SELECT CASE WHEN price < 1000 THEN "дешёвый" ELSE "дорогой" END FROM products',
            'SELECT CASE WHEN price < 1000 THEN "дешёвый" ELSE "дорогой" END FROM products',
        );
    }

    public function testFullExistsExampleKeepsDqsStringLiteral(): void
    {
        $sql = <<<'SQL'
SELECT c.name
FROM customers c
WHERE EXISTS (
    SELECT 1 FROM orders o
    WHERE o.customer_id = c.id AND o.status = "paid"
)
SQL;

        $statement = $this->parseStatement($sql);
        $printed = $this->printer->print($statement);

        self::assertStringContainsString('o.status = "paid"', $printed);

        $reparsed = $this->parseStatement($printed);
        self::assertSame(
            \json_encode($statement, JSON_THROW_ON_ERROR),
            \json_encode($reparsed, JSON_THROW_ON_ERROR),
            'напечатано: ' . $printed,
        );
        self::assertSame($printed, $this->printer->print($reparsed));

        $finder = new NodeFinder(
            static fn ($node): bool => $node instanceof ColumnReference
                && 'paid' === $node->name
                && $node->quoted
        );
        self::assertCount(1, $finder->findAll($reparsed));
    }

    public function testQualifiedQuotedIdentifiersRoundTrip(): void
    {
        self::assertRoundTrip(
            'SELECT o."status", "o".status, "o"."status" FROM orders o',
            'SELECT o."status", "o".status, "o"."status" FROM orders AS o',
        );
    }

    public function testDoubleQuotedIdentifiersInExpressionsRoundTrip(): void
    {
        self::assertRoundTrip(
            'SELECT COALESCE("a", "b"), "x" || "y", -"z" FROM t',
            'SELECT COALESCE("a", "b"), "x" || "y", -"z" FROM t',
        );
    }

    public function testDoubleQuotedIdentifiersInDmlRoundTrip(): void
    {
        self::assertRoundTrip(
            'UPDATE t SET status = "paid" WHERE id = 1',
            'UPDATE t SET status = "paid" WHERE id = 1',
        );
        self::assertRoundTrip(
            'INSERT INTO t (status) VALUES ("paid")',
            'INSERT INTO t (status) VALUES ("paid")',
        );
        self::assertRoundTrip(
            'DELETE FROM t WHERE status = "paid" RETURNING "id"',
            'DELETE FROM t WHERE status = "paid" RETURNING "id"',
        );
    }

    public function testDoubleQuotedIdentifiersInClausesRoundTrip(): void
    {
        self::assertRoundTrip(
            'SELECT "category", COUNT(*) FROM t GROUP BY "category" ORDER BY "category" DESC',
            'SELECT "category", COUNT(*) FROM t GROUP BY "category" ORDER BY "category" DESC',
        );
        self::assertRoundTrip(
            'SELECT "name" COLLATE NOCASE FROM t ORDER BY "name" COLLATE NOCASE DESC',
            'SELECT "name" COLLATE NOCASE FROM t ORDER BY "name" COLLATE NOCASE DESC',
        );
    }

    public function testDoubleQuotedIdentifiersInPostfixExpressionsRoundTrip(): void
    {
        self::assertRoundTrip(
            'SELECT "a" IS NULL, "b" LIKE \'x%\' FROM t',
            'SELECT "a" IS NULL, "b" LIKE \'x%\' FROM t',
        );
        self::assertRoundTrip(
            'SELECT * FROM t WHERE id IN ("a", "b")',
            'SELECT * FROM t WHERE id IN ("a", "b")',
        );
    }

    public function testQuotedFlagsAreJsonSerialized(): void
    {
        $statement = $this->parseStatement('SELECT "paid" FROM t');
        $json = \json_encode($statement, JSON_THROW_ON_ERROR);

        self::assertStringContainsString('"quoted":true', $json);
        self::assertStringContainsString('"tableQuoted":false', $json);
    }
}