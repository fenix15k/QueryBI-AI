<?php

namespace App\Services\Sql;

/** Conjunto de tablas/alias visibles dentro de un bloque SELECT. */
class TableSet
{
    /** @var array<string, array<string,mixed>> alias(minúsculas) => info */
    public array $items = [];
}
