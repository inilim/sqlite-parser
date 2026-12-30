<?php

declare(strict_types=1);

namespace Inilim\Test\Grammar;

use Inilim\SqliteParser\Ast\Expression\BinaryOperation;
use Inilim\SqliteParser\Ast\Expression\Literal;
use Inilim\SqliteParser\Ast\Expression\Parameter;
use Inilim\SqliteParser\Ast\Statement\CompoundSelect;
use Inilim\SqliteParser\Ast\Statement\SelectStatement;
use Inilim\SqliteParser\Parser\Parser;
use Inilim\SqliteParser\Printer\SqlPrinter;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class LimitExpressionTest extends TestCase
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
        $script = $this->parser->parse($sql);
        self::assertCount(1, $script->statements, 'скрипт: ' . $sql);
        $original = $script->statements[0];

        $printed = $this->printer->print($original);
        self::assertSame($expectedPrinted, $printed);

        $reparsed = $this->parser->parse($printed);
        self::assertCount(1, $reparsed->statements, 'напечатано: ' . $printed);

        self::assertSame(
            \json_encode($original, \JSON_THROW_ON_ERROR),
            \json_encode($reparsed->statements[0], \JSON_THROW_ON_ERROR),
            'напечатано: ' . $printed,
        );
        self::assertSame($printed, $this->printer->print($reparsed->statements[0]));
    }

    /**
     * @dataProvider provideExpressionLimitQueries
     */
    public function testExpressionLimitsRoundTrip(string $sql): void
    {
        $this->assertRoundTrip($sql, $sql);
    }

    /**
     * @return iterable<string, array{0:string}>
     */
    public static function provideExpressionLimitQueries(): iterable
    {
        yield 'additive expression' => [
            'SELECT id FROM users ORDER BY id LIMIT 2 + 1',
        ];
        yield 'named parameter' => [
            'SELECT id FROM users ORDER BY id LIMIT {lim}',
        ];
        yield 'offset additive expression' => [
            'SELECT id FROM users ORDER BY id LIMIT 10 OFFSET 1 + 1',
        ];
        yield 'limit and offset parameters' => [
            'SELECT id FROM users ORDER BY id LIMIT {lim} OFFSET {off}',
        ];
    }

    public function testLimitAdditiveExpressionAst(): void
    {
        $stmt = $this->select('SELECT id FROM users ORDER BY id LIMIT 2 + 1');

        self::assertNotNull($stmt->limit);
        self::assertNull($stmt->limit['offset']);

        $limit = $stmt->limit['limit'];
        self::assertInstanceOf(BinaryOperation::class, $limit);
        self::assertSame('+', $limit->operator);

        self::assertInstanceOf(Literal::class, $limit->left);
        self::assertSame(2, $limit->left->value);
        self::assertInstanceOf(Literal::class, $limit->right);
        self::assertSame(1, $limit->right->value);
    }

    public function testLimitNamedParameterAst(): void
    {
        $stmt = $this->select('SELECT id FROM users ORDER BY id LIMIT {lim}');

        self::assertNotNull($stmt->limit);
        self::assertNull($stmt->limit['offset']);

        $limit = $stmt->limit['limit'];
        self::assertInstanceOf(Parameter::class, $limit);
        self::assertSame('lim', $limit->name);
    }

    public function testOffsetAdditiveExpressionAst(): void
    {
        $stmt = $this->select(
            'SELECT id FROM users ORDER BY id LIMIT 10 OFFSET 1 + 1'
        );

        self::assertNotNull($stmt->limit);
        self::assertSame(10, $stmt->limit['limit']);

        $offset = $stmt->limit['offset'];
        self::assertInstanceOf(BinaryOperation::class, $offset);
        self::assertSame('+', $offset->operator);
        self::assertInstanceOf(Literal::class, $offset->left);
        self::assertSame(1, $offset->left->value);
        self::assertInstanceOf(Literal::class, $offset->right);
        self::assertSame(1, $offset->right->value);
    }

    public function testLimitAndOffsetNamedParametersAst(): void
    {
        $stmt = $this->select(
            'SELECT id FROM users ORDER BY id LIMIT {lim} OFFSET {off}'
        );

        self::assertNotNull($stmt->limit);

        $limit = $stmt->limit['limit'];
        $offset = $stmt->limit['offset'];

        self::assertInstanceOf(Parameter::class, $limit);
        self::assertSame('lim', $limit->name);
        self::assertInstanceOf(Parameter::class, $offset);
        self::assertSame('off', $offset->name);
    }

    public function testQuestionMarkParameterInLimit(): void
    {
        $stmt = $this->select('SELECT id FROM users ORDER BY id LIMIT ?');

        self::assertNotNull($stmt->limit);
        self::assertNull($stmt->limit['offset']);

        $limit = $stmt->limit['limit'];
        self::assertInstanceOf(Literal::class, $limit);
        self::assertSame('parameter', $limit->kind);
        self::assertSame('?', $limit->value);

        $this->assertRoundTrip(
            'SELECT id FROM users ORDER BY id LIMIT ?',
            'SELECT id FROM users ORDER BY id LIMIT ?',
        );
    }

    public function testCommaFormWithExpressionsIsNormalizedToOffset(): void
    {
        $sql = 'SELECT id FROM users ORDER BY id LIMIT 1 + 1, 2 + 3';
        $stmt = $this->select($sql);

        self::assertNotNull($stmt->limit);

        $limit = $stmt->limit['limit'];
        $offset = $stmt->limit['offset'];

        self::assertInstanceOf(BinaryOperation::class, $limit);
        self::assertInstanceOf(Literal::class, $limit->left);
        self::assertSame(2, $limit->left->value);
        self::assertInstanceOf(Literal::class, $limit->right);
        self::assertSame(3, $limit->right->value);

        self::assertInstanceOf(BinaryOperation::class, $offset);
        self::assertInstanceOf(Literal::class, $offset->left);
        self::assertSame(1, $offset->left->value);
        self::assertInstanceOf(Literal::class, $offset->right);
        self::assertSame(1, $offset->right->value);

        $this->assertRoundTrip(
            $sql,
            'SELECT id FROM users ORDER BY id LIMIT 2 + 3 OFFSET 1 + 1',
        );
    }

    public function testCompoundSelectLimitExpression(): void
    {
        $script = $this->parser->parse('SELECT 1 UNION SELECT 2 LIMIT 2 + 1');
        self::assertCount(1, $script->statements);

        $stmt = $script->statements[0];
        self::assertInstanceOf(CompoundSelect::class, $stmt);
        self::assertNotNull($stmt->limit);
        self::assertNull($stmt->limit['offset']);

        $limit = $stmt->limit['limit'];
        self::assertInstanceOf(BinaryOperation::class, $limit);
        self::assertSame('+', $limit->operator);

        $this->assertRoundTrip(
            'SELECT 1 UNION SELECT 2 LIMIT 2 + 1',
            'SELECT 1 UNION SELECT 2 LIMIT 2 + 1',
        );
    }
}