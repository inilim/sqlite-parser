<?php

declare(strict_types=1);

namespace Inilim\Test\Grammar;

use Inilim\SqliteParser\Ast\Expression\BinaryOperation;
use Inilim\SqliteParser\Ast\Expression\ColumnReference;
use Inilim\SqliteParser\Ast\Expression\FunctionCall;
use Inilim\SqliteParser\Ast\Expression\Literal;
use Inilim\SqliteParser\Ast\Expression\WindowFunction;
use Inilim\SqliteParser\Ast\Statement\FrameSpec;
use Inilim\SqliteParser\Ast\Statement\SelectStatement;
use Inilim\SqliteParser\Parser\Parser;
use PHPUnit\Framework\TestCase;

/**
 * Тесты оконных функций:
 *   - фреймы `ROWS/RANGE BETWEEN ... AND ...`;
 *   - фреймы без BETWEEN (`ROWS 1 PRECEDING`, `ROWS CURRENT ROW`, ...);
 *   - все виды FrameBound: UNBOUNDED PRECEDING/FOLLOWING, CURRENT ROW,
 *     EXPR PRECEDING/FOLLOWING (включая выражения колонок и арифметику);
 *   - именованные окна `OVER w`;
 *   - соседние формы: `OVER ()`, `OVER (PARTITION BY ... ORDER BY ...)`.
 *
 * @internal
 */
final class WindowFrameTest extends TestCase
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

    private function windowFunction(string $sql): WindowFunction
    {
        $select = $this->select($sql);
        self::assertCount(1, $select->columns, 'скрипт: ' . $sql);

        $expr = $select->columns[0]->expression;
        self::assertInstanceOf(WindowFunction::class, $expr, 'скрипт: ' . $sql);

        return $expr;
    }

    private function frame(string $sql): FrameSpec
    {
        $wf = $this->windowFunction($sql);
        self::assertNotNull($wf->specification, 'скрипт: ' . $sql);
        self::assertNotNull($wf->specification->frame, 'скрипт: ' . $sql);

        return $wf->specification->frame;
    }

    public function testRowsBetween1PrecedingAndCurrentRow(): void
    {
        $wf = $this->windowFunction(
            'SELECT SUM(x) OVER (ORDER BY y ROWS BETWEEN 1 PRECEDING AND CURRENT ROW) AS s FROM t'
        );

        self::assertInstanceOf(FunctionCall::class, $wf->function);
        self::assertSame('SUM', \strtoupper($wf->function->name));
        self::assertNull($wf->windowName);
        self::assertNotNull($wf->specification);
        self::assertNotNull($wf->specification->orderBy);
        self::assertCount(1, $wf->specification->orderBy);
        self::assertNotNull($wf->specification->frame);

        $frame = $wf->specification->frame;
        self::assertSame('ROWS', $frame->unit);
        self::assertSame('EXPR_PRECEDING', $frame->start->type);
        self::assertInstanceOf(Literal::class, $frame->start->expression);
        self::assertSame(1, $frame->start->expression->value);
        self::assertNotNull($frame->end);
        self::assertSame('CURRENT_ROW', $frame->end->type);
        self::assertNull($frame->end->expression);
    }

    /**
     * @dataProvider provideFrameForms
     */
    public function testFrameForms(
        string $frameSql,
        string $expectedUnit,
        string $expectedStartType,
        ?string $expectedEndType,
        ?int $expectedStartInt = null,
        ?int $expectedEndInt = null
    ): void {
        $frame = $this->frame('SELECT SUM(x) OVER (ORDER BY y ' . $frameSql . ') FROM t');

        self::assertSame($expectedUnit, $frame->unit);
        self::assertSame($expectedStartType, $frame->start->type);

        if ($expectedStartInt !== null) {
            self::assertInstanceOf(Literal::class, $frame->start->expression);
            self::assertSame($expectedStartInt, $frame->start->expression->value);
        } else {
            self::assertNull($frame->start->expression);
        }

        if ($expectedEndType === null) {
            self::assertNull($frame->end);
            return;
        }

        self::assertNotNull($frame->end);
        self::assertSame($expectedEndType, $frame->end->type);

        if ($expectedEndInt !== null) {
            self::assertInstanceOf(Literal::class, $frame->end->expression);
            self::assertSame($expectedEndInt, $frame->end->expression->value);
        } else {
            self::assertNull($frame->end->expression);
        }
    }

    /**
     * @return iterable<string, array{0:string,1:string,2:string,3:?string,4?:?int,5?:?int}>
     */
    public static function provideFrameForms(): iterable
    {
        yield 'ROWS BETWEEN 1 PRECEDING AND CURRENT ROW' => [
            'ROWS BETWEEN 1 PRECEDING AND CURRENT ROW',
            'ROWS',
            'EXPR_PRECEDING',
            'CURRENT_ROW',
            1,
        ];
        yield 'ROWS BETWEEN CURRENT ROW AND 1 FOLLOWING' => [
            'ROWS BETWEEN CURRENT ROW AND 1 FOLLOWING',
            'ROWS',
            'CURRENT_ROW',
            'EXPR_FOLLOWING',
            null,
            1,
        ];
        yield 'ROWS BETWEEN 2 PRECEDING AND 3 FOLLOWING' => [
            'ROWS BETWEEN 2 PRECEDING AND 3 FOLLOWING',
            'ROWS',
            'EXPR_PRECEDING',
            'EXPR_FOLLOWING',
            2,
            3,
        ];
        yield 'ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW' => [
            'ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW',
            'ROWS',
            'UNBOUNDED_PRECEDING',
            'CURRENT_ROW',
        ];
        yield 'ROWS BETWEEN CURRENT ROW AND UNBOUNDED FOLLOWING' => [
            'ROWS BETWEEN CURRENT ROW AND UNBOUNDED FOLLOWING',
            'ROWS',
            'CURRENT_ROW',
            'UNBOUNDED_FOLLOWING',
        ];
        yield 'ROWS BETWEEN UNBOUNDED PRECEDING AND UNBOUNDED FOLLOWING' => [
            'ROWS BETWEEN UNBOUNDED PRECEDING AND UNBOUNDED FOLLOWING',
            'ROWS',
            'UNBOUNDED_PRECEDING',
            'UNBOUNDED_FOLLOWING',
        ];
        yield 'RANGE BETWEEN 1 PRECEDING AND CURRENT ROW' => [
            'RANGE BETWEEN 1 PRECEDING AND CURRENT ROW',
            'RANGE',
            'EXPR_PRECEDING',
            'CURRENT_ROW',
            1,
        ];
        yield 'RANGE BETWEEN CURRENT ROW AND 2 FOLLOWING' => [
            'RANGE BETWEEN CURRENT ROW AND 2 FOLLOWING',
            'RANGE',
            'CURRENT_ROW',
            'EXPR_FOLLOWING',
            null,
            2,
        ];
        yield 'RANGE BETWEEN UNBOUNDED PRECEDING AND 2 FOLLOWING' => [
            'RANGE BETWEEN UNBOUNDED PRECEDING AND 2 FOLLOWING',
            'RANGE',
            'UNBOUNDED_PRECEDING',
            'EXPR_FOLLOWING',
            null,
            2,
        ];
        yield 'ROWS 1 PRECEDING' => [
            'ROWS 1 PRECEDING',
            'ROWS',
            'EXPR_PRECEDING',
            null,
            1,
        ];
        yield 'ROWS UNBOUNDED PRECEDING' => [
            'ROWS UNBOUNDED PRECEDING',
            'ROWS',
            'UNBOUNDED_PRECEDING',
            null,
        ];
        yield 'ROWS CURRENT ROW' => [
            'ROWS CURRENT ROW',
            'ROWS',
            'CURRENT_ROW',
            null,
        ];
        yield 'RANGE CURRENT ROW' => [
            'RANGE CURRENT ROW',
            'RANGE',
            'CURRENT_ROW',
            null,
        ];
    }

    public function testWindowSpecificationWithPartitionOrderAndFrame(): void
    {
        $wf = $this->windowFunction(
            'SELECT AVG(x) OVER (PARTITION BY g, h ORDER BY y DESC ROWS BETWEEN 2 PRECEDING AND 3 FOLLOWING) FROM t'
        );

        self::assertNotNull($wf->specification);
        self::assertNotNull($wf->specification->partitionBy);
        self::assertCount(2, $wf->specification->partitionBy);
        self::assertInstanceOf(ColumnReference::class, $wf->specification->partitionBy[0]);
        self::assertInstanceOf(ColumnReference::class, $wf->specification->partitionBy[1]);
        self::assertSame('g', $wf->specification->partitionBy[0]->name);
        self::assertSame('h', $wf->specification->partitionBy[1]->name);

        self::assertNotNull($wf->specification->orderBy);
        self::assertCount(1, $wf->specification->orderBy);
        self::assertTrue($wf->specification->orderBy[0]->desc);

        self::assertNotNull($wf->specification->frame);
        $frame = $wf->specification->frame;
        self::assertSame('ROWS', $frame->unit);
        self::assertSame('EXPR_PRECEDING', $frame->start->type);
        self::assertInstanceOf(Literal::class, $frame->start->expression);
        self::assertSame(2, $frame->start->expression->value);

        self::assertNotNull($frame->end);
        self::assertSame('EXPR_FOLLOWING', $frame->end->type);
        self::assertInstanceOf(Literal::class, $frame->end->expression);
        self::assertSame(3, $frame->end->expression->value);
    }

    public function testFrameBoundWithColumnExpression(): void
    {
        $frame = $this->frame(
            'SELECT SUM(x) OVER (ORDER BY y ROWS BETWEEN n PRECEDING AND m FOLLOWING) FROM t'
        );

        self::assertSame('EXPR_PRECEDING', $frame->start->type);
        self::assertInstanceOf(ColumnReference::class, $frame->start->expression);
        self::assertSame('n', $frame->start->expression->name);

        self::assertNotNull($frame->end);
        self::assertSame('EXPR_FOLLOWING', $frame->end->type);
        self::assertInstanceOf(ColumnReference::class, $frame->end->expression);
        self::assertSame('m', $frame->end->expression->name);
    }

    public function testFrameBoundWithArithmeticExpression(): void
    {
        $frame = $this->frame(
            'SELECT SUM(x) OVER (ORDER BY y ROWS BETWEEN 1 + 1 PRECEDING AND CURRENT ROW) FROM t'
        );

        self::assertSame('EXPR_PRECEDING', $frame->start->type);
        self::assertInstanceOf(BinaryOperation::class, $frame->start->expression);
        self::assertSame('+', $frame->start->expression->operator);
    }

    public function testNamedWindow(): void
    {
        $wf = $this->windowFunction('SELECT SUM(x) OVER w FROM t');

        self::assertSame('w', $wf->windowName);
        self::assertNull($wf->specification);
        self::assertInstanceOf(FunctionCall::class, $wf->function);
        self::assertSame('SUM', \strtoupper($wf->function->name));
    }

    public function testNamedWindowWithAlias(): void
    {
        $select = $this->select('SELECT RANK() OVER win AS r FROM t');
        self::assertCount(1, $select->columns);
        self::assertSame('r', $select->columns[0]->alias);

        $expr = $select->columns[0]->expression;
        self::assertInstanceOf(WindowFunction::class, $expr);
        self::assertSame('win', $expr->windowName);
        self::assertNull($expr->specification);
        self::assertInstanceOf(FunctionCall::class, $expr->function);
        self::assertSame('RANK', \strtoupper($expr->function->name));
        self::assertCount(0, $expr->function->arguments);
    }

    public function testNamedWindowPreservesCase(): void
    {
        $wf = $this->windowFunction('SELECT SUM(x) OVER MyWin FROM t');

        self::assertSame('MyWin', $wf->windowName);
        self::assertNull($wf->specification);
    }

    public function testMultipleNamedWindowsInOneSelect(): void
    {
        $select = $this->select('SELECT SUM(x) OVER w AS total, AVG(x) OVER w AS avg FROM t');
        self::assertCount(2, $select->columns);

        $first = $select->columns[0]->expression;
        $second = $select->columns[1]->expression;
        self::assertInstanceOf(WindowFunction::class, $first);
        self::assertInstanceOf(WindowFunction::class, $second);
        self::assertSame('w', $first->windowName);
        self::assertSame('w', $second->windowName);
        self::assertNull($first->specification);
        self::assertNull($second->specification);
    }

    public function testNamedWindowAndInlineSpecificationInSameSelect(): void
    {
        $select = $this->select('SELECT SUM(x) OVER w, AVG(x) OVER (PARTITION BY g) FROM t');
        self::assertCount(2, $select->columns);

        $named = $select->columns[0]->expression;
        $inline = $select->columns[1]->expression;

        self::assertInstanceOf(WindowFunction::class, $named);
        self::assertInstanceOf(WindowFunction::class, $inline);
        self::assertSame('w', $named->windowName);
        self::assertNull($named->specification);
        self::assertNull($inline->windowName);
        self::assertNotNull($inline->specification);
        self::assertNotNull($inline->specification->partitionBy);
    }

    public function testNamedWindowInsideArithmeticExpression(): void
    {
        $select = $this->select('SELECT SUM(x) OVER w + 1 FROM t');
        self::assertCount(1, $select->columns);

        $expr = $select->columns[0]->expression;
        self::assertInstanceOf(BinaryOperation::class, $expr);
        self::assertSame('+', $expr->operator);
        self::assertInstanceOf(WindowFunction::class, $expr->left);
        self::assertSame('w', $expr->left->windowName);
        self::assertInstanceOf(Literal::class, $expr->right);
        self::assertSame(1, $expr->right->value);
    }

    public function testEllInlineWindowSpecificationStillSupported(): void
    {
        $wf = $this->windowFunction('SELECT SUM(x) OVER (PARTITION BY g ORDER BY y) FROM t');

        self::assertNull($wf->windowName);
        self::assertNotNull($wf->specification);
        self::assertNotNull($wf->specification->partitionBy);
        self::assertNotNull($wf->specification->orderBy);
        self::assertNull($wf->specification->frame);
    }

    public function testEmptyInlineWindowSpecification(): void
    {
        $wf = $this->windowFunction('SELECT SUM(x) OVER () FROM t');

        self::assertNotNull($wf->specification);
        self::assertNull($wf->specification->partitionBy);
        self::assertNull($wf->specification->orderBy);
        self::assertNull($wf->specification->frame);
    }
}