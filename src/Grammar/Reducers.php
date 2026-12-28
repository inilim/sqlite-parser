<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Grammar;

use Inilim\SqliteParser\Ast\Expression;
use Inilim\SqliteParser\Ast\Expression\BinaryOperation;
use Phplrt\Contracts\Lexer\TokenInterface;

/**
 * Вспомогательные операции для редукторов грамматики.
 *
 * @internal
 */
final class Reducers
{
    /**
     * @return list<mixed>
     */
    public static function normalizeRepeat(mixed $rest): array
    {
        if ($rest === null) {
            return [];
        }
        if (!\is_array($rest)) {
            return [$rest];
        }
        if ($rest === []) {
            return [];
        }

        $flat = [];
        foreach ($rest as $item) {
            if (\is_array($item)) {
                foreach (self::normalizeRepeat($item) as $sub) {
                    $flat[] = $sub;
                }
            } else {
                $flat[] = $item;
            }
        }

        return $flat;
    }

    public static function unquoteIdentifier(string $raw): string
    {
        if (\str_starts_with($raw, '"') && \str_ends_with($raw, '"')) {
            return \str_replace('""', '"', \substr($raw, 1, -1));
        }

        if (\str_starts_with($raw, '`') && \str_ends_with($raw, '`')) {
            return \str_replace('``', '`', \substr($raw, 1, -1));
        }

        if (\str_starts_with($raw, '[') && \str_ends_with($raw, ']')) {
            return \substr($raw, 1, -1);
        }

        return $raw;
    }

    /**
     * Проверяет, что сырой токен идентификатора был заключён в двойные кавычки.
     */
    public static function isDoubleQuotedIdentifier(string $raw): bool
    {
        $length = \strlen($raw);

        return 2 <= $length
            && '"' === $raw[0]
            && '"' === $raw[$length - 1];
    }

    /**
     * @param ?string $defaultOperator Если задан — все элементы считаются
     *                                 значениями (без оператора в потоке);
     *                                 иначе — парами [op, value].
     */
    public static function foldLeftBinaryChain(
        Expression $left,
        mixed $rest,
        ?string $defaultOperator = null
    ): Expression {
        $items = self::normalizeRepeat($rest);
        $count = \count($items);

        if ($count === 0) {
            return $left;
        }

        // Режим «список значений» — все элементы Expression, оператор общий.
        if ($defaultOperator !== null) {
            $allValues = true;
            foreach ($items as $item) {
                if ($item instanceof TokenInterface || \is_string($item)) {
                    $allValues = false;
                    break;
                }
            }

            if ($allValues) {
                foreach ($items as $value) {
                    if ($value instanceof Expression) {
                        $left = new BinaryOperation($defaultOperator, $left, $value);
                    }
                }
                return $left;
            }
        }

        // Режим «пары op/value».
        for ($i = 0; $i + 1 < $count; $i += 2) {
            $opRaw = $items[$i];
            $right = $items[$i + 1];

            if ($defaultOperator !== null) {
                $op = $defaultOperator;
            } elseif ($opRaw instanceof TokenInterface) {
                $op = \strtoupper((string) $opRaw->value);
            } elseif (\is_string($opRaw)) {
                $op = \strtoupper($opRaw);
            } else {
                continue;
            }

            if (!$right instanceof Expression) {
                continue;
            }

            $left = new BinaryOperation($op, $left, $right);
        }

        return $left;
    }
}