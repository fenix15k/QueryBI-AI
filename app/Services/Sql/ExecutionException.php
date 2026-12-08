<?php

namespace App\Services\Sql;

use RuntimeException;

class ExecutionException extends RuntimeException
{
    public function __construct(string $message, public int $ms = 0)
    {
        parent::__construct($message);
    }
}
