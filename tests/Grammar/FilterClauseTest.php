<?php

declare(strict_types=1);

namespace Inilim\Test\Grammar;

use Inilim\SqliteParser\Ast\Expression\BinaryOperation;
use Inilim\SqliteParser\Ast\Expression\ColumnReference;
use Inilim\SqliteParser\Ast\Expression\FunctionCall;
use Inilim\SqliteParser\Ast\Expression\InExpression;
use Inilim\SqliteParser\Ast\Expression\IsNullExpression;
use Inilim\SqliteParser\Ast\Expression\WindowFunction;
use Inilim\SqliteParser\Ast\Statement\SelectStatement;
use Inilim\SqliteParser\Parser\Parser;
use Inilim\SqliteParser\Printer\SqlPrinter;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class FilterClauseTest extends TestCase
{
    private Parser $parser;
    private SqlPrinter $printer;

    protected function setUp(): void
    {
        $this->parser = new Parser();
        $this->printer = new SqlPrinter();
    }

    private function select(string $sql): SelectStatement
    {
        $script = $this->parser->parse($sql);
        self::assertCount(1, $script->statements, 'скрипт: ' . $sql);

        $stmt = $script->statements[0];
        self::assertInstanceOf(SelectStatement::class, $stmt, 'скрипт: ' . $sql);

        return $stmt;
    }

    private function assertRoundTrip(string $sql, string $expectedPrinted): void
    {
        $original = $this->parser->parse($sql);
        self::assertCount(1, $original->statements, 'скрипт: ' . $sql);

        $stmt = $original->statements[0];
        $printed = $this->printer->print($stmt);
        self::assertSame($expectedPrinted, $printed);

        $reparsed = $this->parser->parse($printed);
        self::assertCount(1, $reparsed->statements, 'напечатано: ' . $printed);

        self::assertSame(
            \json_encode($stmt, \JSON_THROW_ON_ERROR),
            \json_encode($reparsed->statements[0], \JSON_THROW_ON_ERROR),
            'напечатано: ' . $printed,
        );
        self::assertSame($printed, $this->printer->print($reparsed->statements[0]));
    }

    public function testCountStarWithFilter(): void
    {
        $select = $this->select('SELECT COUNT(*) FILTER (WHERE x > 0) FROM t');

        self::assertCount(1, $select->columns);

        $expr = $select->columns[0]->expression;
        self::assertInstanceOf(FunctionCall::class, $expr);
        self::assertSame('COUNT', \strtoupper($expr->name));
        self::assertCount(1, $expr->arguments);
        self::assertNotNull($expr->filter);
        self::assertInstanceOf(BinaryOperation::class, $expr->filter);
        self::assertSame('>', $expr->filter->operator);
    }

    public function testSumWithFilter(): void
    {
        $select = $this->select('SELECT SUM(x) FILTER (WHERE x > 0) FROM t');

        $expr = $select->columns[0]->expression;
        self::assertInstanceOf(FunctionCall::class, $expr);
        self::assertSame('SUM', \strtoupper($expr->name));
        self::assertCount(1, $expr->arguments);
        self::assertNotNull($expr->filter);
        self::assertInstanceOf(BinaryOperation::class, $expr->filter);
    }

    public function testAggregateWithoutFilterHasNullFilter(): void
    {
        $select = $this->select('SELECT SUM(x) FROM t');

        $expr = $select->columns[0]->expression;
        self::assertInstanceOf(FunctionCall::class, $expr);
        self::assertNull($expr->filter);
    }

    public function testFilterExpressionIsPreserved(): void
    {
        $select = $this->select('SELECT COUNT(*) FILTER (WHERE x > 0 AND y < 10) FROM t');

        $expr = $select->columns[0]->expression;
        self::assertInstanceOf(FunctionCall::class, $expr);
        self::assertNotNull($expr->filter);
        self::assertInstanceOf(BinaryOperation::class, $expr->filter);
        self::assertSame('AND', $expr->filter->operator);
    }

    public function testFilterWithIsNotNull(): void
    {
        $select = $this->select('SELECT COUNT(x) FILTER (WHERE x IS NOT NULL) FROM t');

        $expr = $select->columns[0]->expression;
        self::assertInstanceOf(FunctionCall::class, $expr);
        self::assertNotNull($expr->filter);
        self::assertInstanceOf(IsNullExpression::class, $expr->filter);
    }

    public function testFilterWithDistinctArgument(): void
    {
        $select = $this->select('SELECT COUNT(DISTINCT x) FILTER (WHERE y > 0) FROM t');

        $expr = $select->columns[0]->expression;
        self::assertInstanceOf(FunctionCall::class, $expr);
        self::assertTrue($expr->distinct);
        self::assertCount(1, $expr->arguments);
        self::assertNotNull($expr->filter);
    }

    public function testAggregateWithFilterAndOver(): void
    {
        $select = $this->select(
            'SELECT SUM(x) FILTER (WHERE x > 0) OVER (PARTITION BY g) FROM t'
        );

        $expr = $select->columns[0]->expression;
        self::assertInstanceOf(WindowFunction::class, $expr);
        self::assertInstanceOf(FunctionCall::class, $expr->function);
        self::assertSame('SUM', \strtoupper($expr->function->name));
        self::assertNotNull($expr->function->filter);
        self::assertNotNull($expr->specification);
    }

    public function testAggregateWithFilterAndOverOrderBy(): void
    {
        $select = $this->select(
            'SELECT COUNT(*) FILTER (WHERE x > 0) OVER (ORDER BY y) FROM t'
        );

        $expr = $select->columns[0]->expression;
        self::assertInstanceOf(WindowFunction::class, $expr);
        self::assertInstanceOf(FunctionCall::class, $expr->function);
        self::assertNotNull($expr->function->filter);
        self::assertNotNull($expr->specification);
        self::assertNotNull($expr->specification->orderBy);
    }

    public function testAggregateWithFilterAndNamedWindow(): void
    {
        $select = $this->select('SELECT SUM(x) FILTER (WHERE x > 0) OVER w FROM t');

        $expr = $select->columns[0]->expression;
        self::assertInstanceOf(WindowFunction::class, $expr);
        self::assertNotNull($expr->function->filter);
        self::assertSame('w', $expr->windowName);
        self::assertNull($expr->specification);
    }

    public function testFilterWithAlias(): void
    {
        $select = $this->select(
            'SELECT COUNT(*) FILTER (WHERE x > 0) AS active_count FROM t'
        );

        self::assertSame('active_count', $select->columns[0]->alias);
        $expr = $select->columns[0]->expression;
        self::assertInstanceOf(FunctionCall::class, $expr);
        self::assertNotNull($expr->filter);
    }

    public function testFilterInGroupBy(): void
    {
        $select = $this->select(
            'SELECT g, COUNT(*) FILTER (WHERE x > 0) FROM t GROUP BY g'
        );

        self::assertCount(2, $select->columns);

        $second = $select->columns[1]->expression;
        self::assertInstanceOf(FunctionCall::class, $second);
        self::assertNotNull($second->filter);
    }

    public function testFilterInHaving(): void
    {
        $select = $this->select(
            'SELECT g, COUNT(*) FILTER (WHERE x > 0) AS c FROM t GROUP BY g HAVING c > 1'
        );

        self::assertNotNull($select->having);
    }

    public function testMultipleFilteredAggregatesInSelect(): void
    {
        $select = $this->select(
            'SELECT COUNT(*) FILTER (WHERE x > 0), SUM(x) FILTER (WHERE y < 10) FROM t'
        );

        self::assertCount(2, $select->columns);

        $first = $select->columns[0]->expression;
        $second = $select->columns[1]->expression;
        self::assertInstanceOf(FunctionCall::class, $first);
        self::assertInstanceOf(FunctionCall::class, $second);
        self::assertNotNull($first->filter);
        self::assertNotNull($second->filter);
    }

    public function testFilterWithSubqueryInWhere(): void
    {
        $select = $this->select(
            'SELECT COUNT(*) FILTER (WHERE x IN (SELECT id FROM u)) FROM t'
        );

        $expr = $select->columns[0]->expression;
        self::assertInstanceOf(FunctionCall::class, $expr);
        self::assertNotNull($expr->filter);
        self::assertInstanceOf(InExpression::class, $expr->filter);
    }

    public function testFilterAsColumnIdentifierStillWorks(): void
    {
        $select = $this->select('SELECT filter FROM t');

        $expr = $select->columns[0]->expression;
        self::assertInstanceOf(ColumnReference::class, $expr);
        self::assertSame('filter', $expr->name);
    }

    public function testFilterAsFunctionNameStillWorks(): void
    {
        $select = $this->select('SELECT filter(x) FROM t');

        $expr = $select->columns[0]->expression;
        self::assertInstanceOf(FunctionCall::class, $expr);
        self::assertSame('filter', $expr->name);
        self::assertNull($expr->filter);
    }

    public function testFilterAsTableIdentifierStillWorks(): void
    {
        $select = $this->select('SELECT * FROM filter');

        self::assertNotNull($select->from);
        self::assertSame('filter', $select->from->name);
    }

    public function testFilterCaseInsensitive(): void
    {
        $select = $this->select('SELECT COUNT(*) filter (where x > 0) FROM t');

        $expr = $select->columns[0]->expression;
        self::assertInstanceOf(FunctionCall::class, $expr);
        self::assertNotNull($expr->filter);
    }

    public function testFilterMixedCaseWhere(): void
    {
        $select = $this->select('SELECT COUNT(*) Filter (Where x > 0) FROM t');

        $expr = $select->columns[0]->expression;
        self::assertInstanceOf(FunctionCall::class, $expr);
        self::assertNotNull($expr->filter);
    }

    /**
     * @dataProvider provideRoundTripCases
     */
    public function testRoundTrip(string $sql, string $expectedPrinted): void
    {
        $this->assertRoundTrip($sql, $expectedPrinted);
    }

    /**
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function provideRoundTripCases(): iterable
    {
        yield 'count star' => [
            'SELECT COUNT(*) FILTER (WHERE x > 0) FROM t',
            'SELECT COUNT(*) FILTER (WHERE x > 0) FROM t',
        ];
        yield 'sum' => [
            'SELECT SUM(x) FILTER (WHERE x > 0) FROM t',
            'SELECT SUM(x) FILTER (WHERE x > 0) FROM t',
        ];
        yield 'with alias' => [
            'SELECT COUNT(*) FILTER (WHERE x > 0) AS c FROM t',
            'SELECT COUNT(*) FILTER (WHERE x > 0) AS c FROM t',
        ];
        yield 'case insensitive normalized' => [
            'SELECT COUNT(*) filter (where x > 0) FROM t',
            'SELECT COUNT(*) FILTER (WHERE x > 0) FROM t',
        ];
        yield 'filter and over' => [
            'SELECT SUM(x) FILTER (WHERE x > 0) OVER (PARTITION BY g) FROM t',
            'SELECT SUM(x) FILTER (WHERE x > 0) OVER (PARTITION BY g) FROM t',
        ];
        yield 'filter and named window' => [
            'SELECT SUM(x) FILTER (WHERE x > 0) OVER w FROM t',
            'SELECT SUM(x) FILTER (WHERE x > 0) OVER w FROM t',
        ];
        yield 'multiple aggregates' => [
            'SELECT COUNT(*) FILTER (WHERE x > 0), SUM(x) FILTER (WHERE y < 10) FROM t',
            'SELECT COUNT(*) FILTER (WHERE x > 0), SUM(x) FILTER (WHERE y < 10) FROM t',
        ];
    }

    /**
     * @dataProvider provideInvalidFilterSql
     */
    public function testInvalidFilterSyntaxIsRejected(string $sql): void
    {
        $error = null;

        try {
            $this->parser->parse($sql);
        } catch (\Throwable $e) {
            $error = $e;
        }

        self::assertInstanceOf(
            \Throwable::class,
            $error,
            'ожидали ошибку разбора для: ' . $sql,
        );
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function provideInvalidFilterSql(): iterable
    {
        yield 'filter without parens' => ['SELECT COUNT(*) FILTER WHERE x > 0 FROM t'];
        yield 'filter without where' => ['SELECT COUNT(*) FILTER (x > 0) FROM t'];
        yield 'filter without expr' => ['SELECT COUNT(*) FILTER (WHERE) FROM t'];
        yield 'filter unclosed' => ['SELECT COUNT(*) FILTER (WHERE x > 0 FROM t'];
        yield 'filter before function call' => ['SELECT FILTER (WHERE x > 0) COUNT(*) FROM t'];
        yield 'filter without parens empty' => ['SELECT COUNT(*) FILTER () FROM t'];
    }
}
