<?php

declare(strict_types=1);

namespace Inilim\Test\Grammar;

use Inilim\SqliteParser\Ast\Expression\ColumnReference;
use Inilim\SqliteParser\Ast\Expression\WindowFunction;
use Inilim\SqliteParser\Ast\Statement\CompoundSelect;
use Inilim\SqliteParser\Ast\Statement\OrderBy;
use Inilim\SqliteParser\Ast\Statement\SelectStatement;
use Inilim\SqliteParser\Parser\Parser;
use Inilim\SqliteParser\Printer\SqlPrinter;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class OrderByNullsTest extends TestCase
{
    private Parser $parser;
    private SqlPrinter $printer;

    protected function setUp(): void
    {
        $this->parser = new Parser();
        $this->printer = new SqlPrinter();
    }

    private function parseSelect(string $sql): SelectStatement
    {
        $script = $this->parser->parse($sql);
        self::assertCount(1, $script->statements, 'скрипт: ' . $sql);

        $stmt = $script->statements[0];
        self::assertInstanceOf(SelectStatement::class, $stmt, 'скрипт: ' . $sql);

        return $stmt;
    }

    private function assertRoundTrip(string $sql, string $expectedPrinted): void
    {
        $script = $this->parser->parse($sql);
        self::assertCount(1, $script->statements, 'скрипт: ' . $sql);
        $original = $script->statements[0];

        $printed = $this->printer->print($original);
        self::assertSame($expectedPrinted, $printed);

        $reparsed = $this->parser->parse($printed);
        self::assertCount(1, $reparsed->statements, 'напечатано: ' . $printed);
        self::assertInstanceOf($original::class, $reparsed->statements[0]);

        self::assertSame(
            \json_encode($original, JSON_THROW_ON_ERROR),
            \json_encode($reparsed->statements[0], JSON_THROW_ON_ERROR),
            'напечатано: ' . $printed,
        );
        self::assertSame($printed, $this->printer->print($reparsed->statements[0]));
    }

    public function testMinimalNullsFirst(): void
    {
        $select = $this->parseSelect('SELECT id FROM users ORDER BY score NULLS FIRST');

        self::assertNotNull($select->orderBy);
        self::assertCount(1, $select->orderBy);

        $orderBy = $select->orderBy[0];
        self::assertInstanceOf(OrderBy::class, $orderBy);
        self::assertInstanceOf(ColumnReference::class, $orderBy->expression);
        self::assertSame('score', $orderBy->expression->name);
        self::assertFalse($orderBy->desc);
        self::assertSame(true, $orderBy->nullsFirst);
        self::assertSame(
            'SELECT id FROM users ORDER BY score NULLS FIRST',
            $this->printer->print($select),
        );
    }

    /**
     * @dataProvider provideOrderByNullsVariants
     */
    public function testOrderByNullsVariants(
        string $sql,
        bool $desc,
        ?bool $nullsFirst,
        string $expectedPrinted
    ): void {
        $select = $this->parseSelect($sql);

        self::assertNotNull($select->orderBy);
        self::assertCount(1, $select->orderBy);

        $orderBy = $select->orderBy[0];
        self::assertInstanceOf(OrderBy::class, $orderBy);
        self::assertSame($desc, $orderBy->desc);
        self::assertSame($nullsFirst, $orderBy->nullsFirst);
        self::assertSame($expectedPrinted, $this->printer->print($select));
    }

    /**
     * @return iterable<string, array{0:string,1:bool,2:?bool,3:string}>
     */
    public static function provideOrderByNullsVariants(): iterable
    {
        yield 'nulls last' => [
            'SELECT id FROM users ORDER BY score NULLS LAST',
            false,
            false,
            'SELECT id FROM users ORDER BY score NULLS LAST',
        ];
        yield 'desc nulls first' => [
            'SELECT id FROM users ORDER BY score DESC NULLS FIRST',
            true,
            true,
            'SELECT id FROM users ORDER BY score DESC NULLS FIRST',
        ];
        yield 'desc nulls last' => [
            'SELECT id FROM users ORDER BY score DESC NULLS LAST',
            true,
            false,
            'SELECT id FROM users ORDER BY score DESC NULLS LAST',
        ];
        yield 'asc nulls last normalized' => [
            'SELECT id FROM users ORDER BY score ASC NULLS LAST',
            false,
            false,
            'SELECT id FROM users ORDER BY score NULLS LAST',
        ];
        yield 'lowercase keywords' => [
            'SELECT id FROM users ORDER BY score nulls first',
            false,
            true,
            'SELECT id FROM users ORDER BY score NULLS FIRST',
        ];
    }

    public function testSeveralOrderByItemsWithNulls(): void
    {
        $select = $this->parseSelect(
            'SELECT id FROM users ORDER BY created_at DESC NULLS LAST, score ASC NULLS FIRST'
        );

        self::assertNotNull($select->orderBy);
        self::assertCount(2, $select->orderBy);

        $first = $select->orderBy[0];
        self::assertInstanceOf(OrderBy::class, $first);
        self::assertSame(true, $first->desc);
        self::assertSame(false, $first->nullsFirst);

        $second = $select->orderBy[1];
        self::assertInstanceOf(OrderBy::class, $second);
        self::assertSame(false, $second->desc);
        self::assertSame(true, $second->nullsFirst);

        self::assertSame(
            'SELECT id FROM users ORDER BY created_at DESC NULLS LAST, score NULLS FIRST',
            $this->printer->print($select),
        );
    }

    public function testNullsOrderInWindowOrderBy(): void
    {
        $select = $this->parseSelect(
            'SELECT SUM(x) OVER (ORDER BY y DESC NULLS FIRST) FROM t'
        );

        self::assertCount(1, $select->columns);
        $window = $select->columns[0]->expression;
        self::assertInstanceOf(WindowFunction::class, $window);
        self::assertNotNull($window->specification);
        self::assertNotNull($window->specification->orderBy);
        self::assertCount(1, $window->specification->orderBy);

        $orderBy = $window->specification->orderBy[0];
        self::assertInstanceOf(OrderBy::class, $orderBy);
        self::assertSame(true, $orderBy->desc);
        self::assertSame(true, $orderBy->nullsFirst);
    }

    public function testNullsOrderInCompoundSelect(): void
    {
        $script = $this->parser->parse(
            'SELECT id FROM a UNION SELECT id FROM b ORDER BY id NULLS FIRST'
        );
        self::assertCount(1, $script->statements);

        $stmt = $script->statements[0];
        self::assertInstanceOf(CompoundSelect::class, $stmt);
        self::assertNotNull($stmt->orderBy);
        self::assertCount(1, $stmt->orderBy);

        $orderBy = $stmt->orderBy[0];
        self::assertInstanceOf(OrderBy::class, $orderBy);
        self::assertSame(true, $orderBy->nullsFirst);
        self::assertSame(
            'SELECT id FROM a UNION SELECT id FROM b ORDER BY id NULLS FIRST',
            $this->printer->print($stmt),
        );
    }

    public function testFirstLastNullsRemainOrdinaryIdentifiers(): void
    {
        $select = $this->parseSelect(
            'SELECT first, last, nulls FROM first ORDER BY first NULLS LAST, last'
        );

        self::assertCount(3, $select->columns);

        $exprs = [];
        foreach ($select->columns as $column) {
            $expr = $column->expression;
            self::assertInstanceOf(ColumnReference::class, $expr);
            $exprs[] = $expr->name;
        }
        self::assertSame(['first', 'last', 'nulls'], $exprs);

        self::assertNotNull($select->from);
        self::assertSame('first', $select->from->name);

        self::assertNotNull($select->orderBy);
        self::assertCount(2, $select->orderBy);

        $firstOrder = $select->orderBy[0];
        self::assertInstanceOf(OrderBy::class, $firstOrder);
        self::assertInstanceOf(ColumnReference::class, $firstOrder->expression);
        self::assertSame('first', $firstOrder->expression->name);
        self::assertSame(false, $firstOrder->nullsFirst);

        $secondOrder = $select->orderBy[1];
        self::assertInstanceOf(OrderBy::class, $secondOrder);
        self::assertInstanceOf(ColumnReference::class, $secondOrder->expression);
        self::assertSame('last', $secondOrder->expression->name);
        self::assertSame(null, $secondOrder->nullsFirst);

        self::assertSame(
            'SELECT first, last, nulls FROM first ORDER BY first NULLS LAST, last',
            $this->printer->print($select),
        );
    }

    /**
     * @dataProvider provideInvalidNullsSql
     */
    public function testInvalidNullsSyntaxIsRejected(string $sql): void
    {
        $error = null;

        try {
            $this->parser->parse($sql);
        } catch (\Throwable $e) {
            $error = $e;
        }

        self::assertInstanceOf(\Throwable::class, $error, 'скрипт: ' . $sql);
    }

    /**
     * @return iterable<string, array{0:string}>
     */
    public static function provideInvalidNullsSql(): iterable
    {
        yield 'nulls without first or last' => [
            'SELECT id FROM users ORDER BY score NULLS',
        ];
        yield 'wrong nulls direction' => [
            'SELECT id FROM users ORDER BY score NULLS MIDDLE',
        ];
        yield 'first last without nulls' => [
            'SELECT id FROM users ORDER BY score FIRST LAST',
        ];
        yield 'direction after nulls' => [
            'SELECT id FROM users ORDER BY score NULLS FIRST DESC',
        ];
        yield 'nulls first as bare order expression' => [
            'SELECT id FROM users ORDER BY NULLS FIRST',
        ];
    }

    /**
     * @dataProvider provideRoundTripCases
     */
    public function testRoundTrip(string $sql, string $expectedPrinted): void
    {
        $this->assertRoundTrip($sql, $expectedPrinted);
    }

    /**
     * @return iterable<string, array{0:string,1:string}>
     */
    public static function provideRoundTripCases(): iterable
    {
        yield 'minimal' => [
            'SELECT id FROM users ORDER BY score NULLS FIRST',
            'SELECT id FROM users ORDER BY score NULLS FIRST',
        ];
        yield 'desc last' => [
            'SELECT id FROM users ORDER BY score DESC NULLS LAST',
            'SELECT id FROM users ORDER BY score DESC NULLS LAST',
        ];
        yield 'asc nulls last normalized' => [
            'SELECT id FROM users ORDER BY score ASC NULLS LAST',
            'SELECT id FROM users ORDER BY score NULLS LAST',
        ];
        yield 'lowercase' => [
            'SELECT id FROM users ORDER BY score nulls first',
            'SELECT id FROM users ORDER BY score NULLS FIRST',
        ];
        yield 'multiple items' => [
            'SELECT id FROM users ORDER BY created_at DESC NULLS LAST, score ASC NULLS FIRST',
            'SELECT id FROM users ORDER BY created_at DESC NULLS LAST, score NULLS FIRST',
        ];
        yield 'window order by' => [
            'SELECT SUM(x) OVER (ORDER BY y DESC NULLS FIRST) FROM t',
            'SELECT SUM(x) OVER (ORDER BY y DESC NULLS FIRST) FROM t',
        ];
        yield 'compound select' => [
            'SELECT id FROM a UNION SELECT id FROM b ORDER BY id NULLS FIRST',
            'SELECT id FROM a UNION SELECT id FROM b ORDER BY id NULLS FIRST',
        ];
        yield 'identifiers first last nulls' => [
            'SELECT first, last, nulls FROM first ORDER BY first NULLS LAST, last',
            'SELECT first, last, nulls FROM first ORDER BY first NULLS LAST, last',
        ];
    }
}