<?php

declare(strict_types=1);

namespace Inilim\Test\Ported;

use Inilim\SqliteParser\Parser\Parser;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * Негативные и позитивные граничные тесты для LIMIT/OFFSET и оконных
 * конструкций.
 *
 * @internal
 */
final class RejectInvalidLimitWindowTest extends TestCase
{
    private Parser $parser;

    protected function setUp(): void
    {
        $this->parser = new Parser();
    }

    /**
     * @dataProvider provideRejectedSql
     */
    public function testInvalidSqlIsRejected(string $sql): void
    {
        $error = null;

        try {
            $this->parser->parse($sql);
        } catch (Throwable $e) {
            $error = $e;
        }

        self::assertInstanceOf(Throwable::class, $error, 'ожидали ошибку разбора для: ' . $sql);
    }

    /**
     * @return iterable<string, array{0:string}>
     */
    public static function provideRejectedSql(): iterable
    {
        yield 'limit without values' => ['SELECT * FROM t LIMIT'];
        yield 'limit dangling comma' => ['SELECT * FROM t LIMIT 10,'];
        yield 'limit leading comma' => ['SELECT * FROM t LIMIT , 10'];
        yield 'limit double comma' => ['SELECT * FROM t LIMIT 10, 20, 30'];
        yield 'limit offset without value' => ['SELECT * FROM t LIMIT 10 OFFSET'];
        yield 'limit offset then extra offset' => ['SELECT * FROM t LIMIT 10 OFFSET 5 OFFSET 6'];
        yield 'limit extra int' => ['SELECT * FROM t LIMIT 10 20'];
        yield 'offset without limit' => ['SELECT * FROM t OFFSET 5'];
        yield 'over without target' => ['SELECT SUM(x) OVER FROM t'];
        yield 'over numeric target' => ['SELECT SUM(x) OVER 123 FROM t'];
        yield 'over bare at end' => ['SELECT SUM(x) OVER'];
        yield 'frame between missing and' => ['SELECT SUM(x) OVER (ROWS BETWEEN 1 PRECEDING) FROM t'];
        yield 'frame between missing lower' => ['SELECT SUM(x) OVER (ROWS BETWEEN AND CURRENT ROW) FROM t'];
        yield 'frame between missing upper' => ['SELECT SUM(x) OVER (ROWS BETWEEN 1 PRECEDING AND) FROM t'];
        yield 'frame between missing upper keyword' => ['SELECT SUM(x) OVER (ROWS BETWEEN 1 PRECEDING CURRENT ROW) FROM t'];
        yield 'frame between single row' => ['SELECT SUM(x) OVER (ROWS BETWEEN CURRENT ROW) FROM t'];
        yield 'frame and without between' => ['SELECT SUM(x) OVER (ROWS 1 PRECEDING AND CURRENT ROW) FROM t'];
        yield 'frame unclosed' => ['SELECT SUM(x) OVER (RANGE BETWEEN 1 PRECEDING AND CURRENT ROW FROM t'];
        yield 'partition by without expression' => ['SELECT SUM(x) OVER (PARTITION BY) FROM t'];
        yield 'order by without expression in window' => ['SELECT SUM(x) OVER (ORDER BY) FROM t'];
        yield 'named window then alias keyword' => ['SELECT SUM(x) OVER w AS FROM t'];
        yield 'named window then inline spec' => ['SELECT SUM(x) OVER w (ORDER BY y) FROM t'];
    }

    /**
     * @dataProvider provideAcceptedSql
     */
    public function testValidNeighboursAreAccepted(string $sql): void
    {
        $script = $this->parser->parse($sql);

        self::assertCount(1, $script->statements, 'скрипт: ' . $sql);
    }

    /**
     * @return iterable<string, array{0:string}>
     */
    public static function provideAcceptedSql(): iterable
    {
        yield 'limit' => ['SELECT * FROM t LIMIT 10'];
        yield 'limit offset' => ['SELECT * FROM t LIMIT 10 OFFSET 5'];
        yield 'limit comma' => ['SELECT * FROM t LIMIT 20, 10'];
        yield 'limit comma no spaces' => ['SELECT * FROM t LIMIT 20,10'];
        yield 'negative limit' => ['SELECT * FROM t LIMIT -1'];
        yield 'negative limit with offset' => ['SELECT * FROM t LIMIT -1 OFFSET 5'];
        yield 'comma negative limit' => ['SELECT * FROM t LIMIT 20, -1'];
        yield 'negative hex limit' => ['SELECT * FROM t LIMIT -0x10'];
        yield 'limit lowercase' => ['select * from t limit 10 offset 5'];
        yield 'limit hex' => ['SELECT * FROM t LIMIT 0x10'];
        yield 'limit binary offset hex' => ['SELECT * FROM t LIMIT 0b1010 OFFSET 0x2'];
        yield 'compound limit' => ['SELECT 1 UNION SELECT 2 LIMIT 5, 10'];
        yield 'named window' => ['SELECT SUM(x) OVER w FROM t'];
        yield 'named window with alias' => ['SELECT RANK() OVER win AS r FROM t'];
        yield 'named window arithmetic' => ['SELECT SUM(x) OVER w + 1 FROM t'];
        yield 'named window with order by' => ['SELECT SUM(x) OVER w FROM t ORDER BY y'];
        yield 'empty window spec' => ['SELECT SUM(x) OVER () FROM t'];
        yield 'inline partition order' => ['SELECT SUM(x) OVER (PARTITION BY g ORDER BY y) FROM t'];
        yield 'frame without between' => ['SELECT SUM(x) OVER (ROWS 1 PRECEDING) FROM t'];
        yield 'rows between' => ['SELECT SUM(x) OVER (ROWS BETWEEN 1 PRECEDING AND CURRENT ROW) FROM t'];
        yield 'range between' => ['SELECT SUM(x) OVER (RANGE BETWEEN UNBOUNDED PRECEDING AND UNBOUNDED FOLLOWING) FROM t'];
        yield 'frame only' => ['SELECT SUM(x) OVER (ROWS CURRENT ROW) FROM t'];
    }
}