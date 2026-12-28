<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Parser;

use Inilim\SqliteParser\Ast\Script;
use Phplrt\Source\StringSource;

final class Parser
{
    private readonly SqliteParser $parser;

    public function __construct(?SqliteParser $parser = null)
    {
        $this->parser = $parser ?? new SqliteParser();
    }

    /**
     * @throws \Phplrt\Contracts\Lexer\Exception\LexerExceptionInterface
     * @throws \Phplrt\Contracts\Parser\Exception\ParserExceptionInterface
     */
    public function parse(string $sql): Script
    {
        /** @var Script $script */
        $script = $this->parser->parse(StringSource::createFromString($sql));

        return $script;
    }
}
