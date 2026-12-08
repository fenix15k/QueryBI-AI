<?php

namespace App\Services\Experiments;

/**
 * Compara dos conjuntos de resultados ("execution accuracy", como en Spider/BIRD).
 *
 *  - Se ignora el nombre de las columnas (alias distintos no penalizan).
 *  - Se ignora el orden de las columnas y de las filas (se comparan como multiconjuntos).
 *  - Los números se redondean a 2 decimales; las cadenas se comparan sin distinguir
 *    mayúsculas ni espacios laterales.
 *  - Si el resultado generado trae columnas EXTRA (p. ej. incluye el id además del nombre),
 *    se acepta cuando la referencia puede obtenerse como subconjunto de columnas.
 */
class ResultComparer
{
    /**
     * @param  array<int, array<int, mixed>>  $expected  filas como arreglos posicionales
     * @param  array<int, array<int, mixed>>  $actual
     */
    public function equivalent(array $expected, array $actual): bool
    {
        if (count($expected) !== count($actual)) {
            return false;
        }
        if (count($expected) === 0) {
            return true;
        }

        $e = $this->normalize($expected);
        $a = $this->normalize($actual);

        $ec = count($e[0]);
        $ac = count($a[0]);
        if ($ac < $ec) {
            return false;
        }

        $expCols = $this->columns($e, $ec);
        $actCols = $this->columns($a, $ac);

        $actSig = [];
        foreach ($actCols as $j => $col) {
            $actSig[$j] = $this->signature($col);
        }

        $used = [];
        $mapping = [];
        foreach ($expCols as $i => $col) {
            $sig = $this->signature($col);
            $found = null;
            foreach ($actSig as $j => $s) {
                if (! isset($used[$j]) && $s === $sig) {
                    $found = $j;
                    break;
                }
            }
            if ($found === null) {
                return false;
            }
            $used[$found] = true;
            $mapping[$i] = $found;
        }

        // Firmas iguales no garantizan que las filas coincidan (relación entre columnas): se verifica.
        $expRows = array_map(fn ($r) => implode("\x1F", $r), $e);
        $actRows = [];
        foreach ($a as $row) {
            $proj = [];
            foreach ($mapping as $j) {
                $proj[] = $row[$j];
            }
            $actRows[] = implode("\x1F", $proj);
        }
        sort($expRows);
        sort($actRows);

        return $expRows === $actRows;
    }

    /** @return array<int, array<int, string>> */
    private function normalize(array $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            $r = [];
            foreach (array_values($row) as $v) {
                $r[] = $this->norm($v);
            }
            $out[] = $r;
        }

        return $out;
    }

    private function norm(mixed $v): string
    {
        if ($v === null) {
            return '∅';
        }
        if (is_bool($v)) {
            return $v ? '1' : '0';
        }
        if (is_int($v) || is_float($v) || (is_string($v) && is_numeric($v) && ! preg_match('/^0\d+/', $v))) {
            $s = number_format((float) $v, 2, '.', '');
            $s = rtrim(rtrim($s, '0'), '.');

            return ($s === '' || $s === '-0') ? '0' : $s;
        }

        return mb_strtolower(trim((string) $v));
    }

    private function columns(array $rows, int $count): array
    {
        $cols = array_fill(0, $count, []);
        foreach ($rows as $row) {
            foreach ($row as $j => $v) {
                $cols[$j][] = $v;
            }
        }

        return $cols;
    }

    private function signature(array $col): string
    {
        sort($col);

        return implode("\x1F", $col);
    }
}
