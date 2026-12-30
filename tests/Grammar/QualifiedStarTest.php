<?php

declare(strict_types=1);

namespace Inilim\Test\Grammar;

use Inilim\SqliteParser\Ast\Expression\Star;
use Inilim\SqliteParser\Ast\Statement\InsertStatement;
use Inilim\SqliteParser\Ast\Statement\SelectStatement;
use Inilim\SqliteParser\Parser\Parser;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class QualifiedStarTest extends TestCase
{
    private Parser $parser;

    protected function setUp(): void
    {
        $this->parser = new Parser();
    }

    public function testQualifiedStarInSelectList(): void
    {
        $script = $this->parser->parse('SELECT t.* FROM users t');
        self::assertCount(1, $script->statements);

        $select = $script->statements[0];
        self::assertInstanceOf(SelectStatement::class, $select);
        self::assertCount(1, $select->columns);
        self::assertInstanceOf(Star::class, $select->columns[0]->expression);
        self::assertNotNull($select->from);
        self::assertSame('users', $select->from->name);
        self::assertSame('t', $select->from->alias);
    }

    public function testQualifiedStarWithOrderBy(): void
    {
        $script = $this->parser->parse('SELECT t.* FROM users t ORDER BY t.id DESC');
        self::assertCount(1, $script->statements);

        $select = $script->statements[0];
        self::assertInstanceOf(SelectStatement::class, $select);
        self::assertCount(1, $select->columns);
        self::assertInstanceOf(Star::class, $select->columns[0]->expression);
        self::assertNotNull($select->orderBy);
        self::assertCount(1, $select->orderBy);
        self::assertTrue($select->orderBy[0]->desc);
    }

    public function testQuotedQualifierWithStar(): void
    {
        $script = $this->parser->parse('SELECT "t".* FROM users AS "t"');
        self::assertCount(1, $script->statements);

        $select = $script->statements[0];
        self::assertInstanceOf(SelectStatement::class, $select);
        self::assertCount(1, $select->columns);
        self::assertInstanceOf(Star::class, $select->columns[0]->expression);
        self::assertNotNull($select->from);
        self::assertSame('t', $select->from->alias);
    }

    public function testQualifiedStarInReturning(): void
    {
        $script = $this->parser->parse('INSERT INTO users (id) VALUES (1) RETURNING t.*');
        self::assertCount(1, $script->statements);

        $insert = $script->statements[0];
        self::assertInstanceOf(InsertStatement::class, $insert);
        self::assertNotNull($insert->returning);
        self::assertCount(1, $insert->returning->columns);
        self::assertInstanceOf(Star::class, $insert->returning->columns[0]->expression);
    }
}