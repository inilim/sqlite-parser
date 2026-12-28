<?php

declare(strict_types=1);

namespace Inilim\Test\Grammar;

use Inilim\SqliteParser\Ast\Expression\BinaryOperation;
use Inilim\SqliteParser\Ast\Expression\CollateExpression;
use Inilim\SqliteParser\Ast\Expression\ColumnReference;
use Inilim\SqliteParser\Ast\Expression\InExpression;
use Inilim\SqliteParser\Ast\Expression\IsNullExpression;
use Inilim\SqliteParser\Ast\Expression\LikeExpression;
use Inilim\SqliteParser\Ast\Expression\Literal;
use Inilim\SqliteParser\Ast\Expression\Parameter;
use Inilim\SqliteParser\Ast\Statement\CreateIndexStatement;
use Inilim\SqliteParser\Ast\Statement\CreateTableStatement;
use Inilim\SqliteParser\Ast\Statement\InsertStatement;
use Inilim\SqliteParser\Ast\Statement\SelectStatement;
use Inilim\SqliteParser\Ast\Statement\UpdateStatement;
use Inilim\SqliteParser\Parser\Parser;
use Inilim\SqliteParser\Printer\SqlPrinter;
use PHPUnit\Framework\TestCase;

/**
 * Регрессионные тесты:
 *   - COLLATE как постфиксный оператор выражений (ORDER BY, WHERE, GROUP BY, ...);
 *   - double-quoted идентификаторы;
 *   - именованные плейсхолдеры `{name}`.
 *
 * @internal
 */
final class CollateQuotedIdentParameterTest extends TestCase
{
    private Parser $parser;

    protected function setUp(): void
    {
        $this->parser = new Parser();
    }

    private function select(string $sql): SelectStatement
    {
        $script = $this->parser->parse($sql);
        self::assertCount(1, $script->statements, 'скрипт: ' . $sql);

        $stmt = $script->statements[0];
        self::assertInstanceOf(SelectStatement::class, $stmt, 'скрипт: ' . $sql);

        return $stmt;
    }

    private function assertRoundTrip(string $sql): void
    {
        $printer = new SqlPrinter();

        $script = $this->parser->parse($sql);
        self::assertCount(1, $script->statements, 'скрипт: ' . $sql);

        $stmt = $script->statements[0];
        $printed = $printer->print($stmt);

        $reparsed = $this->parser->parse($printed);
        self::assertCount(1, $reparsed->statements, 'напечатано: ' . $printed);

        self::assertSame(
            \json_encode($stmt, JSON_THROW_ON_ERROR),
            \json_encode($reparsed->statements[0], JSON_THROW_ON_ERROR),
            'напечатано: ' . $printed,
        );
        self::assertSame($printed, $printer->print($reparsed->statements[0]));
    }

    // =====================================================================
    // COLLATE
    // =====================================================================

    public function testOrderByCollateMinimalRepro(): void
    {
        $select = $this->select('SELECT id FROM t ORDER BY name COLLATE NOCASE');

        self::assertNotNull($select->orderBy);
        self::assertCount(1, $select->orderBy);

        $orderBy = $select->orderBy[0];
        $expr = $orderBy->expression;
        self::assertInstanceOf(CollateExpression::class, $expr);
        self::assertInstanceOf(ColumnReference::class, $expr->expression);
        self::assertSame('name', $expr->expression->name);
        self::assertSame('NOCASE', $expr->collation);
        self::assertFalse($orderBy->desc);
    }

    public function testOrderByCollateWithSeveralItems(): void
    {
        $select = $this->select(
            'SELECT dept, COUNT(*) AS cnt FROM users GROUP BY dept ORDER BY cnt DESC, dept COLLATE NOCASE LIMIT 3'
        );

        self::assertNotNull($select->orderBy);
        self::assertCount(2, $select->orderBy);

        $first = $select->orderBy[0];
        self::assertTrue($first->desc);
        self::assertInstanceOf(ColumnReference::class, $first->expression);
        self::assertSame('cnt', $first->expression->name);

        $second = $select->orderBy[1];
        self::assertFalse($second->desc);
        self::assertInstanceOf(CollateExpression::class, $second->expression);
        self::assertInstanceOf(ColumnReference::class, $second->expression->expression);
        self::assertSame('dept', $second->expression->expression->name);
        self::assertSame('NOCASE', $second->expression->collation);
    }

    public function testOrderByCollateWithDirection(): void
    {
        $select = $this->select(
            'SELECT id FROM users ORDER BY name DESC, created_at COLLATE NOCASE ASC'
        );

        self::assertNotNull($select->orderBy);
        self::assertCount(2, $select->orderBy);

        self::assertTrue($select->orderBy[0]->desc);

        $collate = $select->orderBy[1];
        self::assertFalse($collate->desc);
        self::assertInstanceOf(CollateExpression::class, $collate->expression);
        self::assertInstanceOf(ColumnReference::class, $collate->expression->expression);
        self::assertSame('created_at', $collate->expression->expression->name);
        self::assertSame('NOCASE', $collate->expression->collation);
    }

    public function testCollateInWhereComparison(): void
    {
        $select = $this->select("SELECT * FROM t WHERE x COLLATE NOCASE = 'a'");

        self::assertNotNull($select->where);
        self::assertInstanceOf(BinaryOperation::class, $select->where);
        self::assertSame('=', $select->where->operator);
        self::assertInstanceOf(CollateExpression::class, $select->where->left);
        self::assertInstanceOf(ColumnReference::class, $select->where->left->expression);
        self::assertSame('x', $select->where->left->expression->name);
        self::assertSame('NOCASE', $select->where->left->collation);
        self::assertInstanceOf(Literal::class, $select->where->right);
    }

    public function testCollateInGroupBy(): void
    {
        $select = $this->select('SELECT x FROM t GROUP BY x COLLATE NOCASE');

        self::assertNotNull($select->groupBy);
        self::assertCount(1, $select->groupBy->expressions);
        self::assertInstanceOf(CollateExpression::class, $select->groupBy->expressions[0]);
    }

    public function testCollateInSelectList(): void
    {
        $select = $this->select('SELECT x COLLATE NOCASE AS c FROM t');

        self::assertCount(1, $select->columns);
        self::assertSame('c', $select->columns[0]->alias);
        self::assertInstanceOf(CollateExpression::class, $select->columns[0]->expression);
    }

    public function testCollateChainedWithIsNullAndLike(): void
    {
        $select = $this->select("SELECT x COLLATE NOCASE IS NULL, y COLLATE NOCASE LIKE 'a%' FROM t");

        self::assertCount(2, $select->columns);

        $first = $select->columns[0]->expression;
        self::assertInstanceOf(IsNullExpression::class, $first);
        self::assertInstanceOf(CollateExpression::class, $first->expression);

        $second = $select->columns[1]->expression;
        self::assertInstanceOf(LikeExpression::class, $second);
        self::assertInstanceOf(CollateExpression::class, $second->expression);
    }

    public function testCollateWithQuotedCollationName(): void
    {
        $select = $this->select('SELECT x FROM t ORDER BY x COLLATE "NOCASE"');

        self::assertNotNull($select->orderBy);
        $expr = $select->orderBy[0]->expression;
        self::assertInstanceOf(CollateExpression::class, $expr);
        self::assertSame('NOCASE', $expr->collation);
    }

    public function testCollateInCreateIndexExpression(): void
    {
        $script = $this->parser->parse('CREATE INDEX idx ON t (x COLLATE NOCASE)');
        self::assertCount(1, $script->statements);

        $stmt = $script->statements[0];
        self::assertInstanceOf(CreateIndexStatement::class, $stmt);
        self::assertCount(1, $stmt->columns);
        self::assertInstanceOf(CollateExpression::class, $stmt->columns[0]);
    }

    public function testPrinterRendersCollateExpressions(): void
    {
        $printer = new SqlPrinter();
        $select = $this->select('SELECT x COLLATE NOCASE FROM t ORDER BY x COLLATE NOCASE DESC');

        self::assertSame(
            'SELECT x COLLATE NOCASE FROM t ORDER BY x COLLATE NOCASE DESC',
            $printer->print($select),
        );
    }

    public function testPrinterParenthesizesBinaryOperandOfCollate(): void
    {
        $printer = new SqlPrinter();
        $select = $this->select('SELECT (a || b) COLLATE NOCASE FROM t');

        self::assertSame(
            'SELECT (a || b) COLLATE NOCASE FROM t',
            $printer->print($select),
        );
    }

    public function testCollateRoundTrip(): void
    {
        $this->assertRoundTrip('SELECT id FROM t ORDER BY name COLLATE NOCASE');
        $this->assertRoundTrip('SELECT id FROM users ORDER BY name DESC, created_at COLLATE NOCASE ASC');
        $this->assertRoundTrip("SELECT * FROM t WHERE x COLLATE NOCASE = 'a'");
        $this->assertRoundTrip('SELECT x COLLATE NOCASE FROM t GROUP BY x COLLATE NOCASE');
        $this->assertRoundTrip('CREATE INDEX idx ON t (x COLLATE NOCASE)');
    }

    // =====================================================================
    // Double-quoted identifiers
    // =====================================================================

    public function testDoubleQuotedColumnIsColumnReference(): void
    {
        $select = $this->select('SELECT "id" FROM users');

        self::assertCount(1, $select->columns);
        $expr = $select->columns[0]->expression;
        self::assertInstanceOf(ColumnReference::class, $expr);
        self::assertSame('id', $expr->name);
        self::assertNull($expr->table);
    }

    public function testDoubleQuotedQualifiedColumnAndTableAlias(): void
    {
        $select = $this->select('SELECT "u"."id" FROM "users" AS "u"');

        self::assertNotNull($select->from);
        self::assertSame('users', $select->from->name);
        self::assertSame('u', $select->from->alias);

        $expr = $select->columns[0]->expression;
        self::assertInstanceOf(ColumnReference::class, $expr);
        self::assertSame('id', $expr->name);
        self::assertSame('u', $expr->table);
    }

    public function testMixedQuotedAndUnquotedQualifiers(): void
    {
        $select = $this->select('SELECT u."id", "u".id FROM "users" u');

        $first = $select->columns[0]->expression;
        $second = $select->columns[1]->expression;

        self::assertInstanceOf(ColumnReference::class, $first);
        self::assertSame('id', $first->name);
        self::assertSame('u', $first->table);

        self::assertInstanceOf(ColumnReference::class, $second);
        self::assertSame('id', $second->name);
        self::assertSame('u', $second->table);
    }

    public function testDoubleQuotedIdentifierWithEscapedQuote(): void
    {
        $select = $this->select('SELECT "a""b" FROM t');

        $expr = $select->columns[0]->expression;
        self::assertInstanceOf(ColumnReference::class, $expr);
        self::assertSame('a"b', $expr->name);
    }

    public function testDoubleQuotedReservedWordIsIdentifierAndPrinterQuotesIt(): void
    {
        $select = $this->select('SELECT "select" FROM "from"');

        $expr = $select->columns[0]->expression;
        self::assertInstanceOf(ColumnReference::class, $expr);
        self::assertSame('select', $expr->name);

        self::assertNotNull($select->from);
        self::assertSame('from', $select->from->name);

        $printed = (new SqlPrinter())->print($select);
        self::assertSame('SELECT "select" FROM "from"', $printed);
    }

    public function testDoubleQuotedAliasInSelectAndTable(): void
    {
        $select = $this->select('SELECT a AS "the alias" FROM "my table" AS "t alias"');

        self::assertSame('the alias', $select->columns[0]->alias);

        self::assertNotNull($select->from);
        self::assertSame('my table', $select->from->name);
        self::assertSame('t alias', $select->from->alias);
    }

    public function testDoubleQuotedIdentifiersInDmlAndDdl(): void
    {
        $insertScript = $this->parser->parse('INSERT INTO "users" ("id", "name") VALUES (1, \'x\')');
        $insert = $insertScript->statements[0];
        self::assertInstanceOf(InsertStatement::class, $insert);
        self::assertSame('users', $insert->table);
        self::assertSame(['id', 'name'], $insert->columns);

        $createScript = $this->parser->parse('CREATE TABLE "users" ("id" INTEGER, "name" TEXT)');
        $create = $createScript->statements[0];
        self::assertInstanceOf(CreateTableStatement::class, $create);
        self::assertSame('users', $create->table);
        self::assertSame('id', $create->columns[0]->name);
        self::assertSame('name', $create->columns[1]->name);

        $updateScript = $this->parser->parse('UPDATE "users" SET "name" = \'x\' WHERE "id" = 1');
        $update = $updateScript->statements[0];
        self::assertInstanceOf(UpdateStatement::class, $update);
        self::assertSame('users', $update->table);
        self::assertSame('name', $update->assignments[0]->column);
    }

    public function testBacktickAndBracketIdentifiers(): void
    {
        $select = $this->select('SELECT `id`, [name] FROM [users]');

        $first = $select->columns[0]->expression;
        self::assertInstanceOf(ColumnReference::class, $first);
        self::assertSame('id', $first->name);

        $second = $select->columns[1]->expression;
        self::assertInstanceOf(ColumnReference::class, $second);
        self::assertSame('name', $second->name);

        self::assertNotNull($select->from);
        self::assertSame('users', $select->from->name);
    }

    public function testQuotedColumnInOrderByWithCollate(): void
    {
        $select = $this->select('SELECT id FROM users ORDER BY "name" COLLATE NOCASE');

        self::assertNotNull($select->orderBy);
        $expr = $select->orderBy[0]->expression;
        self::assertInstanceOf(CollateExpression::class, $expr);
        self::assertInstanceOf(ColumnReference::class, $expr->expression);
        self::assertSame('name', $expr->expression->name);
    }

    public function testDoubleQuotedIdentifierPrinterRoundTrip(): void
    {
        $this->assertRoundTrip('SELECT "id" FROM users');
        $this->assertRoundTrip('SELECT "u"."id" FROM "users" AS "u"');
        $this->assertRoundTrip('SELECT a AS "the alias" FROM "my table" AS "t alias"');
        $this->assertRoundTrip('INSERT INTO "users" ("id", "name") VALUES (1, \'x\')');
        $this->assertRoundTrip('CREATE TABLE "users" ("id" INTEGER, "name" TEXT)');
        $this->assertRoundTrip('UPDATE "users" SET "name" = \'x\' WHERE "id" = 1');
    }

    // =====================================================================
    // Named parameters {name}
    // =====================================================================

    public function testNamedParameterInWhereExpression(): void
    {
        $select = $this->select('SELECT * FROM users WHERE age > {min_age}');

        self::assertNotNull($select->where);
        self::assertInstanceOf(BinaryOperation::class, $select->where);
        self::assertSame('>', $select->where->operator);

        self::assertInstanceOf(ColumnReference::class, $select->where->left);
        self::assertSame('age', $select->where->left->name);

        self::assertInstanceOf(Parameter::class, $select->where->right);
        self::assertSame('min_age', $select->where->right->name);
    }

    public function testNamedParameterCanContainDigitsAndUnderscore(): void
    {
        $select = $this->select('SELECT * FROM users WHERE age > {min_age_2}');

        self::assertNotNull($select->where);
        self::assertInstanceOf(BinaryOperation::class, $select->where);
        self::assertInstanceOf(Parameter::class, $select->where->right);
        self::assertSame('min_age_2', $select->where->right->name);
    }

    public function testNamedParametersInInsertValuesAndInList(): void
    {
        $script = $this->parser->parse('INSERT INTO t (a, b) VALUES ({a}, {b})');
        $insert = $script->statements[0];
        self::assertInstanceOf(InsertStatement::class, $insert);
        self::assertNotNull($insert->rows);
        self::assertCount(1, $insert->rows);
        self::assertInstanceOf(Parameter::class, $insert->rows[0][0]);
        self::assertSame('a', $insert->rows[0][0]->name);
        self::assertInstanceOf(Parameter::class, $insert->rows[0][1]);
        self::assertSame('b', $insert->rows[0][1]->name);

        $select = $this->select('SELECT * FROM t WHERE id IN ({id1}, {id2})');
        self::assertNotNull($select->where);
        self::assertInstanceOf(InExpression::class, $select->where);
        self::assertCount(2, $select->where->list);
        self::assertInstanceOf(Parameter::class, $select->where->list[0]);
        self::assertInstanceOf(Parameter::class, $select->where->list[1]);
    }

    public function testNamedParameterPrintsWithBraces(): void
    {
        $select = $this->select('SELECT * FROM users WHERE age > {min_age}');
        $printed = (new SqlPrinter())->print($select);

        self::assertSame('SELECT * FROM users WHERE age > {min_age}', $printed);
    }

    public function testNamedParameterPrinterRoundTrip(): void
    {
        $this->assertRoundTrip('SELECT * FROM users WHERE age > {min_age}');
        $this->assertRoundTrip('INSERT INTO t (a, b) VALUES ({a}, {b})');
        $this->assertRoundTrip('SELECT * FROM t WHERE id IN ({id1}, {id2})');
        $this->assertRoundTrip('SELECT {x} + {y} FROM t');
    }

    public function testQuestionMarkParameterStillParsesAndPrints(): void
    {
        $select = $this->select('SELECT * FROM t WHERE id = ?');

        self::assertNotNull($select->where);
        self::assertInstanceOf(BinaryOperation::class, $select->where);
        self::assertInstanceOf(Literal::class, $select->where->right);
        self::assertSame('parameter', $select->where->right->kind);
        self::assertSame('?', $select->where->right->value);

        $printed = (new SqlPrinter())->print($select);
        self::assertSame('SELECT * FROM t WHERE id = ?', $printed);
    }
}