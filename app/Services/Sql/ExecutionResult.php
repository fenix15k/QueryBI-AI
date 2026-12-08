<?php

namespace App\Services\Sql;

class ExecutionResult
{
    /**
     * @param  string[]  $columns
     * @param  array<int,array<int,mixed>>  $rows  filas posicionales
     */
    public function __construct(
        public array $columns,
        public array $rows,
        public bool $truncated,
        public int $ms,
    ) {
    }

    public function rowCount(): int
    {
        return count($this->rows);
    }
}
