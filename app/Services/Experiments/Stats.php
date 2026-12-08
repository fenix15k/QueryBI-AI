<?php

namespace App\Services\Experiments;

/** Estadística básica para comparar enfoques (sin dependencias externas). */
class Stats
{
    /**
     * Intervalo de confianza de Wilson al 95 % para una proporción.
     *
     * @return array{0:float,1:float}
     */
    public static function wilson(int $successes, int $n, float $z = 1.96): array
    {
        if ($n === 0) {
            return [0.0, 0.0];
        }
        $p = $successes / $n;
        $den = 1 + $z * $z / $n;
        $centre = $p + $z * $z / (2 * $n);
        $margin = $z * sqrt(($p * (1 - $p) + $z * $z / (4 * $n)) / $n);

        return [max(0.0, ($centre - $margin) / $den), min(1.0, ($centre + $margin) / $den)];
    }

    /**
     * Prueba de McNemar con corrección de continuidad para muestras pareadas
     * (los mismos casos evaluados con dos enfoques).
     *
     * @param  int  $b  casos que A acierta y B falla
     * @param  int  $c  casos que A falla y B acierta
     * @return array{chi2:float, p:float, b:int, c:int}
     */
    public static function mcnemar(int $b, int $c): array
    {
        $total = $b + $c;
        if ($total === 0) {
            return ['chi2' => 0.0, 'p' => 1.0, 'b' => $b, 'c' => $c];
        }
        $chi2 = pow(max(0, abs($b - $c) - 1), 2) / $total;

        // chi-cuadrado con 1 g.l.: p = erfc(sqrt(chi2 / 2))
        return ['chi2' => $chi2, 'p' => self::erfc(sqrt($chi2 / 2)), 'b' => $b, 'c' => $c];
    }

    /** Función de error complementaria (aproximación de Numerical Recipes, error < 1.2e-7). */
    public static function erfc(float $x): float
    {
        $z = abs($x);
        $t = 1 / (1 + 0.5 * $z);
        $r = $t * exp(-$z * $z - 1.26551223 + $t * (1.00002368 + $t * (0.37409196 + $t * (0.09678418
            + $t * (-0.18628806 + $t * (0.27886807 + $t * (-1.13520398 + $t * (1.48851587
            + $t * (-0.82215223 + $t * 0.17087277)))))))));

        return $x >= 0 ? $r : 2 - $r;
    }

    public static function mean(array $xs): float
    {
        return empty($xs) ? 0.0 : array_sum($xs) / count($xs);
    }

    public static function percentile(array $xs, float $p): float
    {
        if (empty($xs)) {
            return 0.0;
        }
        sort($xs);
        $idx = ($p / 100) * (count($xs) - 1);
        $lo = (int) floor($idx);
        $hi = (int) ceil($idx);

        return $xs[$lo] + ($xs[$hi] - $xs[$lo]) * ($idx - $lo);
    }
}
