<?php

namespace App\Console\Commands;

use App\Models\Experiment;
use App\Services\Experiments\ExperimentRunner;
use Illuminate\Console\Command;

class RunExperiment extends Command
{
    protected $signature = 'querybi:experiment {experiment : ID del experimento} {--approach=* : Limitar a estos enfoques} {--pending : Solo casos aún no ejecutados}';

    protected $description = 'Ejecuta todos los casos de un experimento con cada enfoque (reproducible desde la línea de comandos)';

    public function handle(ExperimentRunner $runner): int
    {
        $experiment = Experiment::with('cases')->findOrFail($this->argument('experiment'));
        $approaches = $this->option('approach') ?: $experiment->approaches;
        $total = $experiment->cases->count() * count($approaches);
        $bar = $this->output->createProgressBar($total);
        $bar->start();

        foreach ($approaches as $approach) {
            foreach ($experiment->cases as $case) {
                if ($this->option('pending') && $experiment->runs()->where('experiment_case_id', $case->id)->where('approach', $approach)->exists()) {
                    $bar->advance();
                    continue;
                }
                $runner->runCase($experiment, $case, $approach);
                $bar->advance();
            }
        }
        $bar->finish();
        $this->newLine(2);
        $this->info('Listo. Revise los resultados en la sección Experimentos.');

        return self::SUCCESS;
    }
}
