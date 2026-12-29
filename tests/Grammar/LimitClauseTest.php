<?php

declare(strict_types=1);

namespace Inilim\Test\Grammar;

use Inilim\SqliteParser\Ast\Statement\CompoundSelect;
use Inilim\SqliteParser\Ast\Statement\CreateViewStatement;
use Inilim\SqliteParser\Ast\Statement\ExplainStatement;
use Inilim\SqliteParser\Ast\Statement\InsertStatement;
use Inilim\SqliteParser\Ast\Statement\SelectStatement;
use Inilim\SqliteParser\Parser\Parser;
use PHPUnit\Framework\TestCase;

/**
 * Регрессионные тесты LIMIT/OFFSET.
 *
 * Покрывают:
 *   - заполнение `$statement->limit` массивом `['limit' => int, 'offset' => ?int]`;
 *   - обе формы SQLite: `LIMIT count OFFSET offset` и `LIMIT offset, count`;
 *   - отрицательные и положительно-знаковые целочисленные LIMIT/OFFSET;
 *   - составные SELECT, подзапросы, INSERT ... SELECT, VIEW, EXPLAIN;
 *   - отсутствие «протекания» LIMIT на соседние инструкции;
 *   - hex/bin integer literals.
 *
 * @internal
 */
final class LimitClauseTest extends TestCase
{
    private Parser $parser;

    protected function setUp(): void
    {
        $this->parser = new Parser();
    }

    private function parseSelect(string $sql): SelectStatement
    {
        $script = $this->parser->parse($sql);
        self::assertCount(1, $script->statements, 'скрипт: ' . $sql);

        $stmt = $script->statements[0];
        self::assertInstanceOf(SelectStatement::class, $stmt, 'скрипт: ' . $sql);

        return $stmt;
    }

    public function testReportedQueryPopulatesLimitAndOffset(): void
    {
        $stmt = $this->parseSelect('SELECT id FROM users ORDER BY name LIMIT 10 OFFSET 5');

        self::assertSame(['limit' => 10, 'offset' => 5], $stmt->limit);
        self::assertNotNull($stmt->orderBy);
        self::assertCount(1, $stmt->orderBy);
    }

    public function testCommaLimitFormIsSupported(): void
    {
        $stmt = $this->parseSelect('SELECT id FROM users ORDER BY name LIMIT 20, 10');

        self::assertSame(['limit' => 10, 'offset' => 20], $stmt->limit);
        self::assertNotNull($stmt->orderBy);
    }

    public function testReportedNegativeLimitQueryIsParsed(): void
    {
        $stmt = $this->parseSelect('SELECT id FROM users ORDER BY id LIMIT -1');

        self::assertSame(['limit' => -1, 'offset' => null], $stmt->limit);
        self::assertNotNull($stmt->orderBy);
        self::assertCount(1, $stmt->orderBy);
    }

    /**
     * @dataProvider provideLimitForms
     *
     * @param array{limit:int,offset:?int} $expected
     */
    public function testLimitFormsPopulateLimitArray(string $sql, array $expected): void
    {
        $stmt = $this->parseSelect($sql);

        self::assertSame($expected, $stmt->limit);
    }

    /**
     * @return iterable<string, array{0:string,1:array{limit:int,offset:?int}}>
     */
    public static function provideLimitForms(): iterable
    {
        yield 'limit only' => ['SELECT * FROM t LIMIT 10', ['limit' => 10, 'offset' => null]];
        yield 'limit zero' => ['SELECT * FROM t LIMIT 0', ['limit' => 0, 'offset' => null]];
        yield 'limit and offset' => ['SELECT * FROM t LIMIT 10 OFFSET 5', ['limit' => 10, 'offset' => 5]];
        yield 'limit and zero offset' => ['SELECT * FROM t LIMIT 10 OFFSET 0', ['limit' => 10, 'offset' => 0]];
        yield 'comma form offset zero' => ['SELECT * FROM t LIMIT 0, 25', ['limit' => 25, 'offset' => 0]];
        yield 'comma form standard' => ['SELECT * FROM t LIMIT 20, 10', ['limit' => 10, 'offset' => 20]];
        yield 'comma form no spaces' => ['SELECT * FROM t LIMIT 20,10', ['limit' => 10, 'offset' => 20]];
        yield 'comma form limit zero' => ['SELECT * FROM t LIMIT 5, 0', ['limit' => 0, 'offset' => 5]];
        yield 'negative limit' => [
            'SELECT id FROM users ORDER BY id LIMIT -1',
            ['limit' => -1, 'offset' => null],
        ];
        yield 'negative limit with offset' => [
            'SELECT * FROM t LIMIT -1 OFFSET 5',
            ['limit' => -1, 'offset' => 5],
        ];
        yield 'comma negative limit' => [
            'SELECT * FROM t LIMIT 20, -1',
            ['limit' => -1, 'offset' => 20],
        ];
        yield 'negative hex limit' => [
            'SELECT * FROM t LIMIT -0x10',
            ['limit' => -16, 'offset' => null],
        ];
        yield 'positive limit sign' => [
            'SELECT * FROM t LIMIT +10',
            ['limit' => 10, 'offset' => null],
        ];
        yield 'lowercase keywords' => ['select * from t limit 10 offset 5', ['limit' => 10, 'offset' => 5]];
        yield 'mixed case comma' => ['SELECT * FROM t LiMiT 2, 3', ['limit' => 3, 'offset' => 2]];
        yield 'with distinct' => ['SELECT DISTINCT a FROM t LIMIT 3', ['limit' => 3, 'offset' => null]];
        yield 'with where group having order' => [
            'SELECT a, COUNT(*) FROM t WHERE a > 0 GROUP BY a HAVING COUNT(*) > 1 ORDER BY a DESC LIMIT 100 OFFSET 200',
            ['limit' => 100, 'offset' => 200],
        ];
        yield 'hex limit' => ['SELECT * FROM t LIMIT 0x10', ['limit' => 16, 'offset' => null]];
        yield 'binary limit and hex offset' => [
            'SELECT * FROM t LIMIT 0b1010 OFFSET 0x2',
            ['limit' => 10, 'offset' => 2],
        ];
        yield 'comma hex and binary' => [
            'SELECT * FROM t LIMIT 0x2, 0b1010',
            ['limit' => 10, 'offset' => 2],
        ];
        yield 'multiline' => [
            "SELECT *\nFROM t\nORDER BY a\nLIMIT 20,\n10",
            ['limit' => 10, 'offset' => 20],
        ];
    }

    public function testSelectWithoutLimitHasNullLimit(): void
    {
        $stmt = $this->parseSelect('SELECT id FROM users ORDER BY name');

        self::assertNull($stmt->limit);
    }

    public function testLimitIsPopulatedInCompoundSelect(): void
    {
        $script = $this->parser->parse('SELECT 1 UNION SELECT 2 ORDER BY 1 LIMIT 10 OFFSET 5');
        self::assertCount(1, $script->statements);

        $stmt = $script->statements[0];
        self::assertInstanceOf(CompoundSelect::class, $stmt);
        self::assertSame(['limit' => 10, 'offset' => 5], $stmt->limit);
        self::assertCount(2, $stmt->selects);
        self::assertNull($stmt->selects[0]->limit);
        self::assertNull($stmt->selects[1]->limit);
    }

    public function testCommaLimitIsPopulatedInCompoundSelect(): void
    {
        $script = $this->parser->parse('SELECT 1 UNION ALL SELECT 2 LIMIT 20, 10');
        self::assertCount(1, $script->statements);

        $stmt = $script->statements[0];
        self::assertInstanceOf(CompoundSelect::class, $stmt);
        self::assertSame(['limit' => 10, 'offset' => 20], $stmt->limit);
    }

    public function testLimitDoesNotLeakIntoNextStatement(): void
    {
        $script = $this->parser->parse('SELECT 1 LIMIT 5; SELECT 2;');
        self::assertCount(2, $script->statements);

        $first = $script->statements[0];
        $second = $script->statements[1];
        self::assertInstanceOf(SelectStatement::class, $first);
        self::assertInstanceOf(SelectStatement::class, $second);

        self::assertSame(['limit' => 5, 'offset' => null], $first->limit);
        self::assertNull($second->limit);
    }

    public function testLimitInsideDerivedTable(): void
    {
        $script = $this->parser->parse(
            'SELECT * FROM (SELECT id FROM users LIMIT 5 OFFSET 2) AS u'
        );
        self::assertCount(1, $script->statements);

        $outer = $script->statements[0];
        self::assertInstanceOf(SelectStatement::class, $outer);
        self::assertNull($outer->limit);
        self::assertNotNull($outer->from);
        self::assertNotNull($outer->from->subquery);

        $inner = $outer->from->subquery;
        self::assertInstanceOf(SelectStatement::class, $inner);
        self::assertSame(['limit' => 5, 'offset' => 2], $inner->limit);
    }

    public function testLimitInsideInsertSelect(): void
    {
        $script = $this->parser->parse(
            'INSERT INTO t (a) SELECT a FROM u ORDER BY a LIMIT 5 OFFSET 1'
        );
        self::assertCount(1, $script->statements);

        $insert = $script->statements[0];
        self::assertInstanceOf(InsertStatement::class, $insert);
        self::assertNotNull($insert->select);
        self::assertInstanceOf(SelectStatement::class, $insert->select);
        self::assertSame(['limit' => 5, 'offset' => 1], $insert->select->limit);
    }

    public function testLimitInsideCreateView(): void
    {
        $script = $this->parser->parse('CREATE VIEW v AS SELECT * FROM t LIMIT 3');
        self::assertCount(1, $script->statements);

        $view = $script->statements[0];
        self::assertInstanceOf(CreateViewStatement::class, $view);
        self::assertInstanceOf(SelectStatement::class, $view->select);
        self::assertSame(['limit' => 3, 'offset' => null], $view->select->limit);
    }

    public function testLimitInsideExplain(): void
    {
        $script = $this->parser->parse('EXPLAIN SELECT * FROM t LIMIT 1');
        self::assertCount(1, $script->statements);

        $explain = $script->statements[0];
        self::assertInstanceOf(ExplainStatement::class, $explain);
        self::assertInstanceOf(SelectStatement::class, $explain->statement);
        self::assertSame(['limit' => 1, 'offset' => null], $explain->statement->limit);
    }
}