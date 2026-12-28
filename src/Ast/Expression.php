<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast;

/**
 * (Literal, ColumnReference, BinaryOperation, FunctionCall, ...).
 */
abstract class Expression extends Node {}
