<?php

namespace App\Services\Sql;

/** Ámbito de un bloque SELECT (consulta principal, subconsulta o CTE). */
class SqlScope
{
    public int $plainDepth = 0;
    public bool $fromActive = false;
    public bool $expectTable = false;

    public function __construct(public ?SqlScope $parent, public TableSet $set)
    {
    }

    /** @return TableSet[] conjunto propio + ancestros (para resolver correlaciones) */
    public function chain(): array
    {
        $chain = [$this->set];
        for ($p = $this->parent; $p !== null; $p = $p->parent) {
            $chain[] = $p->set;
        }

        return $chain;
    }
}
