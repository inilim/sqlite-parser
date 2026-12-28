<?php

declare(strict_types=1);

namespace Inilim\SqliteParser\Ast;

/**
 * (SelectStatement, InsertStatement, CreateTableStatement, ...).
 */
abstract class Statement extends Node {}
