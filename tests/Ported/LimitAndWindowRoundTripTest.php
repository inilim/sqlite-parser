<?php

declare(strict_types=1);

namespace Inilim\Test\Ported;

use Inilim\SqliteParser\Parser\Parser;
use Inilim\SqliteParser\Printer\SqlPrinter;
use PHPUnit\Framework\TestCase;

/**
 * Round-trip тесты для LIMIT/OFFSET, оконных фреймов и именованных окон:
 *
 *   parse(sql) → print → parse(printed) → print
 *
 * Проверяют, что:
 *   - печатается ожидаемый нормализованный SQL;
 *   - повторный разбор даёт тот же AST (сравнение по JSON);
 *   - повторная печать идемпотентна.
 *
 * @internal
 */
final class LimitAndWindowRoundTripTest extends TestCase
{
    /**
     * @dataProvider provideRoundTripCases
     */
    public function testRoundTrip(string $sql, string $expectedPrinted): void
    {
        $parser = new Parser();
        $printer = new SqlPrinter();

        $script = $parser->parse($sql);
        self::assertCount(1, $script->statements, 'скрипт: ' . $sql);
        $original = $script->statements[0];

        $printed = $printer->print($original);
        self::assertSame($expectedPrinted, $printed);

        $reparsed = $parser->parse($printed);
        self::assertCount(1, $reparsed->statements, 'напечатано: ' . $printed);
        $second = $reparsed->statements[0];
        self::assertInstanceOf($original::class, $second);

        self::assertSame(
            \json_encode($original, JSON_THROW_ON_ERROR),
            \json_encode($second, JSON_THROW_ON_ERROR),
            'напечатано: ' . $printed,
        );

        self::assertSame($printed, $printer->print($second));
    }

    /**
     * @return iterable<string, array{0:string,1:string}>
     */
    public static function provideRoundTripCases(): iterable
    {
        yield 'limit and offset' => [
            'SELECT id FROM users ORDER BY name LIMIT 10 OFFSET 5',
            'SELECT id FROM users ORDER BY name LIMIT 10 OFFSET 5',
        ];
        yield 'limit only' => [
            'SELECT * FROM t LIMIT 5',
            'SELECT * FROM t LIMIT 5',
        ];
        yield 'comma form normalized' => [
            'SELECT id FROM users ORDER BY name LIMIT 20, 10',
            'SELECT id FROM users ORDER BY name LIMIT 10 OFFSET 20',
        ];
        yield 'compound comma normalized' => [
            'SELECT 1 UNION ALL SELECT 2 LIMIT 20, 10',
            'SELECT 1 UNION ALL SELECT 2 LIMIT 10 OFFSET 20',
        ];
        yield 'negative limit' => [
            'SELECT id FROM users ORDER BY id LIMIT -1',
            'SELECT id FROM users ORDER BY id LIMIT -1',
        ];
        yield 'negative limit and offset' => [
            'SELECT id FROM users ORDER BY id LIMIT -1 OFFSET 5',
            'SELECT id FROM users ORDER BY id LIMIT -1 OFFSET 5',
        ];
        yield 'comma negative limit normalized' => [
            'SELECT id FROM users ORDER BY name LIMIT 20, -1',
            'SELECT id FROM users ORDER BY name LIMIT -1 OFFSET 20',
        ];
        yield 'negative hex limit normalized' => [
            'SELECT 1 LIMIT -0x10',
            'SELECT 1 LIMIT -16',
        ];
        yield 'positive limit sign normalized' => [
            'SELECT 1 LIMIT +10',
            'SELECT 1 LIMIT 10',
        ];
        yield 'hex limit normalized' => [
            'SELECT 1 LIMIT 0x10',
            'SELECT 1 LIMIT 16',
        ];
        yield 'binary and hex normalized' => [
            'SELECT 1 LIMIT 0b1010 OFFSET 0x2',
            'SELECT 1 LIMIT 10 OFFSET 2',
        ];
        yield 'comma binary normalized' => [
            'SELECT 1 LIMIT 0x2, 0b1010',
            'SELECT 1 LIMIT 10 OFFSET 2',
        ];
        yield 'rows between' => [
            'SELECT SUM(x) OVER (ORDER BY y ROWS BETWEEN 1 PRECEDING AND CURRENT ROW) FROM t',
            'SELECT SUM(x) OVER (ORDER BY y ROWS BETWEEN 1 PRECEDING AND CURRENT ROW) FROM t',
        ];
        yield 'range between' => [
            'SELECT SUM(x) OVER (ORDER BY y RANGE BETWEEN UNBOUNDED PRECEDING AND UNBOUNDED FOLLOWING) FROM t',
            'SELECT SUM(x) OVER (ORDER BY y RANGE BETWEEN UNBOUNDED PRECEDING AND UNBOUNDED FOLLOWING) FROM t',
        ];
        yield 'frame without between' => [
            'SELECT AVG(x) OVER (ROWS 1 PRECEDING) FROM t',
            'SELECT AVG(x) OVER (ROWS 1 PRECEDING) FROM t',
        ];
        yield 'frame with partition order between' => [
            'SELECT AVG(x) OVER (PARTITION BY g ORDER BY y ROWS BETWEEN 2 PRECEDING AND 3 FOLLOWING) FROM t',
            'SELECT AVG(x) OVER (PARTITION BY g ORDER BY y ROWS BETWEEN 2 PRECEDING AND 3 FOLLOWING) FROM t',
        ];
        yield 'frame bound with column expressions' => [
            'SELECT AVG(x) OVER (ORDER BY y ROWS BETWEEN n PRECEDING AND m FOLLOWING) FROM t',
            'SELECT AVG(x) OVER (ORDER BY y ROWS BETWEEN n PRECEDING AND m FOLLOWING) FROM t',
        ];
        yield 'named window' => [
            'SELECT SUM(x) OVER w FROM t',
            'SELECT SUM(x) OVER w FROM t',
        ];
        yield 'named window with alias' => [
            'SELECT RANK() OVER win AS r FROM t',
            'SELECT RANK() OVER win AS r FROM t',
        ];
        yield 'named window in arithmetic' => [
            'SELECT SUM(x) OVER w + 1 FROM t',
            'SELECT SUM(x) OVER w + 1 FROM t',
        ];
        yield 'empty inline window' => [
            'SELECT SUM(x) OVER () FROM t',
            'SELECT SUM(x) OVER () FROM t',
        ];
    }
}