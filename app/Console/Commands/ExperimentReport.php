<?php

namespace App\Console\Commands;

use App\Models\Experiment;
use App\Services\Experiments\MetricsCalculator;
use Illuminate\Console\Command;

class ExperimentReport extends Command
{
    protected $signature = 'querybi:experiment-report {experiment : ID del experimento} {--output= : Ruta del archivo .md a generar (por defecto, la salida estándar)}';

    protected $description = 'Genera las tablas de resultados del experimento en Markdown, listas para pegar en el informe';

    public function handle(MetricsCalculator $calculator): int
    {
        $exp = Experiment::with('dataSource')->findOrFail($this->argument('experiment'));
        $m = $calculator->forExperiment($exp);
        $label = fn ($a) => config("querybi.approaches.$a.label", $a);
        $pct = fn ($v) => number_format($v * 100, 1).' %';

        $md = "# Resultados — {$exp->name}\n\n";
        $md .= "- **Fuente de datos:** {$exp->dataSource->name}\n- **Temperatura:** {$exp->temperature}\n";
        $md .= '- **Casos:** '.$exp->cases()->count()."\n- **Generado:** ".now()->toDateTimeString()."\n\n";

        $md .= "## Métricas por enfoque\n\n| Enfoque | n | SQL válido | Ejecutable | Precisión | IC 95 % | Latencia IA (ms) | Tokens | Costo total (US\$) |\n|---|--:|--:|--:|--:|--:|--:|--:|--:|\n";
        foreach ($m['summary'] as $s) {
            $md .= sprintf("| %s | %d | %s | %s | **%s** (%d/%d) | %d–%d %% | %s | %s | %s |\n",
                $label($s['approach']), $s['n'], $pct($s['valid_rate']), $pct($s['exec_rate']), $pct($s['accuracy']), $s['correct'], $s['n'],
                round($s['ci_low'] * 100), round($s['ci_high'] * 100), number_format($s['avg_ai_ms']), number_format($s['avg_tokens']), number_format($s['total_cost'], 3));
        }

        $md .= "\n## Precisión por dificultad\n\n| Enfoque | Fácil | Media | Difícil |\n|---|--:|--:|--:|\n";
        foreach ($m['summary'] as $s) {
            $row = [];
            foreach (['easy', 'medium', 'hard'] as $d) {
                $x = $s['by_difficulty'][$d] ?? null;
                $row[] = $x ? $pct($x['accuracy']).' ('.$x['correct'].'/'.$x['n'].')' : '—';
            }
            $md .= "| {$label($s['approach'])} | ".implode(' | ', $row)." |\n";
        }

        $md .= "\n## Tipos de resultado\n\n| Enfoque | Correcto | Resultado distinto | Error de ejecución | Rechazado | Sin SQL | Error de IA |\n|---|--:|--:|--:|--:|--:|--:|\n";
        foreach ($m['summary'] as $s) {
            $e = $s['errors'];
            $md .= "| {$label($s['approach'])} | {$e['none']} | {$e['wrong_result']} | {$e['execution']} | {$e['validation']} | {$e['no_sql']} | {$e['ai_error']} |\n";
        }

        if ($m['comparisons']) {
            $md .= "\n## Comparación pareada contra la línea base (McNemar)\n\n| Enfoque | Pareados | Solo base | Solo enfoque | Δ precisión | χ² | p |\n|---|--:|--:|--:|--:|--:|--:|\n";
            foreach ($m['comparisons'] as $c) {
                $md .= sprintf("| %s | %d | %d | %d | %+.1f pp | %.2f | %s |\n", $label($c['other']), $c['paired_cases'], $c['only_base'], $c['only_other'],
                    $c['delta_accuracy'] * 100, $c['chi2'], $c['p_value'] < 0.001 ? '< 0,001' : number_format($c['p_value'], 3));
            }
        }

        if ($path = $this->option('output')) {
            file_put_contents($path, $md);
            $this->info("Reporte escrito en {$path}");
        } else {
            $this->line($md);
        }

        return self::SUCCESS;
    }
}
