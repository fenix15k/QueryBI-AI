<?php

namespace App\Services\Experiments;

use App\Models\Experiment;

/**
 * Calcula las métricas del experimento por enfoque y las comparaciones pareadas.
 *
 * Métricas por enfoque:
 *   valid_rate      % de SQL que pasa el validador
 *   exec_rate       % de SQL que se ejecuta sin error
 *   accuracy        % de resultados idénticos al SQL de referencia (execution accuracy) + IC 95 % de Wilson
 *   latencia / tokens / costo medios
 *   por dificultad y desglose de errores
 * Comparación: prueba de McNemar (pareada) de cada enfoque contra el primero (línea base).
 */
class MetricsCalculator
{
    public function forExperiment(Experiment $experiment): array
    {
        $runs = $experiment->runs()
            ->where('error_type', '!=', 'gold_error')
            ->orderBy('id')
            ->get(['id', 'experiment_case_id', 'approach', 'is_valid', 'is_executed', 'is_correct', 'error_type', 'ai_ms', 'exec_ms', 'input_tokens', 'output_tokens', 'cost_usd'])
            ->groupBy(fn ($r) => $r->experiment_case_id.'|'.$r->approach)
            ->map(fn ($g) => $g->last()->toArray())  // última ejecución por caso+enfoque
            ->values()
            ->all();

        $difficulty = $experiment->cases()->pluck('difficulty', 'id')->all();

        return $this->compute($runs, $difficulty, (array) $experiment->approaches, $experiment->cases()->count());
    }

    /**
     * @param  array<int,array<string,mixed>>  $runs  una fila por (caso, enfoque)
     * @param  array<int|string,string>  $difficulty  caso_id => dificultad
     * @param  string[]  $approaches
     */
    public function compute(array $runs, array $difficulty, array $approaches, int $totalCases = 0): array
    {
        $byApproach = [];
        foreach ($approaches as $a) {
            $byApproach[$a] = [];
        }
        foreach ($runs as $r) {
            $byApproach[$r['approach']][$r['experiment_case_id']] = $r;
        }

        $summary = [];
        foreach ($byApproach as $approach => $rows) {
            $n = count($rows);
            $valid = $exec = $correct = 0;
            $ai = $execMs = $tokens = $cost = [];
            $errors = ['none' => 0, 'ai_error' => 0, 'no_sql' => 0, 'validation' => 0, 'execution' => 0, 'wrong_result' => 0];
            $diff = [];
            foreach ($rows as $caseId => $r) {
                $valid += (int) $r['is_valid'];
                $exec += (int) $r['is_executed'];
                $correct += (int) $r['is_correct'];
                $errors[$r['error_type']] = ($errors[$r['error_type']] ?? 0) + 1;
                if ($r['ai_ms'] !== null) {
                    $ai[] = $r['ai_ms'];
                }
                if ($r['exec_ms'] !== null) {
                    $execMs[] = $r['exec_ms'];
                }
                $tokens[] = (int) $r['input_tokens'] + (int) $r['output_tokens'];
                $cost[] = (float) $r['cost_usd'];
                $d = $difficulty[$caseId] ?? 'medium';
                $diff[$d]['n'] = ($diff[$d]['n'] ?? 0) + 1;
                $diff[$d]['correct'] = ($diff[$d]['correct'] ?? 0) + (int) $r['is_correct'];
            }
            [$lo, $hi] = Stats::wilson($correct, $n);
            foreach ($diff as $d => $v) {
                $diff[$d]['accuracy'] = $v['n'] ? $v['correct'] / $v['n'] : 0;
            }
            $summary[$approach] = [
                'approach' => $approach,
                'n' => $n,
                'valid' => $valid, 'valid_rate' => $n ? $valid / $n : 0,
                'executed' => $exec, 'exec_rate' => $n ? $exec / $n : 0,
                'correct' => $correct, 'accuracy' => $n ? $correct / $n : 0,
                'ci_low' => $lo, 'ci_high' => $hi,
                'avg_ai_ms' => Stats::mean($ai), 'p95_ai_ms' => Stats::percentile($ai, 95),
                'avg_exec_ms' => Stats::mean($execMs),
                'avg_tokens' => Stats::mean($tokens),
                'avg_cost' => Stats::mean($cost), 'total_cost' => array_sum($cost),
                'errors' => $errors,
                'by_difficulty' => $diff,
            ];
        }

        // Comparaciones pareadas contra la línea base (primer enfoque)
        $comparisons = [];
        $base = $approaches[0] ?? null;
        if ($base !== null) {
            foreach (array_slice($approaches, 1) as $other) {
                $b = $c = $both = $neither = 0; // b: base acierta y other falla; c: al revés
                $common = array_intersect(array_keys($byApproach[$base]), array_keys($byApproach[$other]));
                foreach ($common as $caseId) {
                    $x = (bool) $byApproach[$base][$caseId]['is_correct'];
                    $y = (bool) $byApproach[$other][$caseId]['is_correct'];
                    if ($x && $y) {
                        $both++;
                    } elseif ($x) {
                        $b++;
                    } elseif ($y) {
                        $c++;
                    } else {
                        $neither++;
                    }
                }
                $test = Stats::mcnemar($b, $c);
                $n = count($common);
                $comparisons[] = [
                    'base' => $base, 'other' => $other, 'paired_cases' => $n,
                    'both_correct' => $both, 'only_base' => $b, 'only_other' => $c, 'neither' => $neither,
                    'delta_accuracy' => $n ? ($both + $c) / $n - ($both + $b) / $n : 0,
                    'chi2' => $test['chi2'], 'p_value' => $test['p'],
                    'significant' => $test['p'] < 0.05,
                ];
            }
        }

        $done = $runs === [] ? 0 : min(array_map('count', $byApproach) ?: [0]);

        return [
            'summary' => array_values($summary),
            'comparisons' => $comparisons,
            'total_cases' => $totalCases,
            'completed_cases' => $done,
        ];
    }
}
